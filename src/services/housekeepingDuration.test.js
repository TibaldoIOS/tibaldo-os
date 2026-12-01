import assert from "node:assert/strict";
import test from "node:test";
import {
  calculateHousekeepingDuration,
  isHousekeepingDurationRequired,
  parseHousekeepingDuration,
  summarizeHousekeepingCompensation,
  summarizeHousekeepingDurations,
} from "./housekeepingDuration.js";

test("accepts canonical minutes used by housekeeping and customer service", () => {
  assert.deepEqual(parseHousekeepingDuration("115"), { raw: "115", minutes: 115, valid: true, applicable: true, reason: null });
  assert.deepEqual(parseHousekeepingDuration("150"), { raw: "150", minutes: 150, valid: true, applicable: true, reason: null });
});

test("preserves valid French decimal and grouped numeric formats", () => {
  assert.equal(parseHousekeepingDuration("115,5").minutes, 115.5);
  assert.equal(parseHousekeepingDuration("115.5").minutes, 115.5);
  assert.equal(parseHousekeepingDuration("1 150,5").minutes, 1150.5);
  assert.equal(parseHousekeepingDuration("1\u202f150,5").minutes, 1150.5);
});

test("rejects the proven text regression without extracting date digits", () => {
  const result = parseHousekeepingDuration("Service client du 5 au 11/10");
  assert.equal(result.valid, false);
  assert.equal(result.minutes, null);
  assert.equal(result.reason, "DURATION_NOT_NUMERIC");
});

test("rejects dates, arbitrary text and empty values", () => {
  for (const value of ["11/10/2026", "texte", "12 minutes", "", null]) {
    const result = parseHousekeepingDuration(value);
    assert.equal(result.valid, false);
    assert.equal(result.minutes, null);
  }
});

test("accepts positive numeric cumulative durations above 24 hours", () => {
  assert.equal(parseHousekeepingDuration("2880").minutes, 2880);
  assert.equal(parseHousekeepingDuration("51110").minutes, 51110);
});

test("excludes invalid rows from totals instead of silently turning them into zero", () => {
  const menage = parseHousekeepingDuration("150");
  const serviceClient = parseHousekeepingDuration("115");
  const invalid = parseHousekeepingDuration("Service client du 5 au 11/10");
  const summary = summarizeHousekeepingDurations([
    { serviceType: "Ménage Airbnb", durationValid: menage.valid, durationApplicable: menage.applicable, minutes: menage.minutes },
    { serviceType: "Service client", durationValid: serviceClient.valid, durationApplicable: serviceClient.applicable, minutes: serviceClient.minutes },
    { serviceType: "Service client", durationValid: invalid.valid, durationApplicable: invalid.applicable, minutes: invalid.minutes },
  ]);

  assert.deepEqual(summary, { totalMinutes: 265, validCount: 2, invalidCount: 1, notApplicableCount: 0, complete: false });
  assert.equal(summary.totalMinutes / 60, 4 + 25 / 60);
});

test("marks a fully valid 10–11 October total as complete", () => {
  const rows = ["150", "115"].map((raw) => {
    const duration = parseHousekeepingDuration(raw);
    return { durationValid: duration.valid, durationApplicable: duration.applicable, minutes: duration.minutes };
  });

  assert.deepEqual(summarizeHousekeepingDurations(rows), {
    totalMinutes: 265,
    validCount: 2,
    invalidCount: 0,
    notApplicableCount: 0,
    complete: true,
  });
});

test("treats an empty linen duration as non-applicable and preserves linen pay", () => {
  const duration = parseHousekeepingDuration("", { required: false });
  const summary = summarizeHousekeepingCompensation([{
    serviceType: "Linge",
    durationValid: duration.valid,
    durationApplicable: duration.applicable,
    minutes: duration.minutes,
    linenCleaned: 3,
    purchases: 0,
  }], 15, 3);

  assert.equal(duration.valid, true);
  assert.equal(duration.applicable, false);
  assert.equal(summary.invalidCount, 0);
  assert.equal(summary.complete, true);
  assert.equal(summary.laborEstimate, 0);
  assert.equal(summary.linenPay, 9);
  assert.equal(summary.totalToPayEstimate, 9);
});

test("keeps an empty housekeeping duration visible as an incomplete anomaly", () => {
  const duration = parseHousekeepingDuration("", { required: true });
  const summary = summarizeHousekeepingDurations([{
    serviceType: "Ménage Airbnb",
    durationValid: duration.valid,
    durationApplicable: duration.applicable,
    minutes: duration.minutes,
  }]);

  assert.equal(duration.valid, false);
  assert.equal(duration.reason, "DURATION_MISSING");
  assert.equal(summary.invalidCount, 1);
  assert.equal(summary.complete, false);
});

test("treats purchase-only rows with an empty duration as non-applicable and preserves reimbursement", () => {
  assert.equal(isHousekeepingDurationRequired("🛒 Achats"), false);
  assert.equal(isHousekeepingDurationRequired("Ménage Airbnb"), true);
  assert.equal(isHousekeepingDurationRequired("Service client"), true);

  const duration = parseHousekeepingDuration("", {
    required: isHousekeepingDurationRequired("🛒 Achats"),
  });
  const summary = summarizeHousekeepingCompensation([{
    serviceType: "🛒 Achats",
    durationValid: duration.valid,
    durationApplicable: duration.applicable,
    minutes: duration.minutes,
    linenCleaned: 0,
    purchases: 12.5,
  }], 15, 3);

  assert.equal(duration.valid, true);
  assert.equal(duration.applicable, false);
  assert.equal(summary.invalidCount, 0);
  assert.equal(summary.complete, true);
  assert.equal(summary.laborEstimate, 0);
  assert.equal(summary.purchases, 12.5);
  assert.equal(summary.totalToPayEstimate, 12.5);
});

test("keeps a present invalid purchase-only duration visible as an anomaly", () => {
  const duration = parseHousekeepingDuration("texte", {
    required: isHousekeepingDurationRequired("🛒 Achats"),
  });

  assert.equal(duration.valid, false);
  assert.equal(duration.applicable, true);
  assert.equal(duration.reason, "DURATION_NOT_NUMERIC");
});

test("converts Fives baskets to time separately from linen sets", () => {
  const values = [["", "Linge", "0"], ["", "Linge", ""], ["", "Linge", "2"], ["60", "Ménage", "1"]];
  const rows = values.map(([raw, type, baskets]) => {
    const d = calculateHousekeepingDuration(raw, type, baskets);
    return { durationApplicable: d.applicable, durationValid: d.valid, minutes: d.minutes, linenCleaned: 3 };
  });
  const result = summarizeHousekeepingCompensation(rows, 15, 3);
  assert.equal(result.totalMinutes, 150);
  assert.equal(result.linenCleaned, 12);
  assert.equal(result.linenPay, 36);
  assert.equal(result.complete, true);
  assert.equal(calculateHousekeepingDuration("texte", "Ménage", "1").valid, false);
  assert.equal(calculateHousekeepingDuration("", "Ménage", "").valid, false);
  assert.equal(calculateHousekeepingDuration("", "Linge", "-2").valid, false);
});

import { describe, expect, it } from "vitest";
import formatters from "../../../resources/js/formatters.js";

// "Agora" nos testes: 10/01/2027, 12:00 em São Paulo (15:00 UTC)
const now = new Date("2027-01-10T15:00:00Z");

describe("formatters.timeAgo", () => {
  it("says 'agora' for less than a minute", () => {
    const thirtySecondsAgo = "2027-01-10T14:59:30Z";

    expect(formatters.timeAgo(thirtySecondsAgo, now)).toBe("agora");
  });

  it("counts minutes up to one hour", () => {
    const fiveMinutesAgo = "2027-01-10T14:55:00Z";

    expect(formatters.timeAgo(fiveMinutesAgo, now)).toBe("há 5 min");
  });

  it("counts hours up to one day", () => {
    const twoHoursAgo = "2027-01-10T13:00:00Z";

    expect(formatters.timeAgo(twoHoursAgo, now)).toBe("há 2 h");
  });

  it("says 'ontem' for the previous day of São Paulo, even when it was less than 48 hours ago", () => {
    const yesterdayMorning = "2027-01-09T11:00:00Z";

    expect(formatters.timeAgo(yesterdayMorning, now)).toBe("ontem");
  });

  it("uses day and month for older dates, in São Paulo time and without a dot", () => {
    // 01:00 UTC de 23/12 ainda é 22/12 em São Paulo
    const earlyMorningUtc = "2026-12-23T01:00:00Z";

    expect(formatters.timeAgo(earlyMorningUtc, now)).toBe("22 dez");
  });

  it("treats a future date as 'agora'", () => {
    const inTheFuture = "2027-01-10T18:00:00Z";

    expect(formatters.timeAgo(inTheFuture, now)).toBe("agora");
  });

  it("returns an empty text for an invalid date", () => {
    expect(formatters.timeAgo("não é data", now)).toBe("");
  });
});

import { describe, expect, it } from "vitest";
import statisticsChart from "../../../resources/js/statistics-chart.js";

const statuses = [
  { key: "scheduled", label: "Agendadas", colorClass: "bg-status-scheduled" },
  {
    key: "in_progress",
    label: "Em andamento",
    colorClass: "bg-status-in-progress",
  },
  { key: "completed", label: "Concluídas", colorClass: "bg-status-completed" },
  { key: "cancelled", label: "Canceladas", colorClass: "bg-status-cancelled" },
];

const monthNames = {
  1: "Janeiro",
  2: "Fevereiro",
  3: "Março",
};

function month(number, counts = {}) {
  const trips = {
    scheduled: 0,
    in_progress: 0,
    completed: 0,
    cancelled: 0,
    ...counts,
  };
  const total =
    trips.scheduled + trips.in_progress + trips.completed + trips.cancelled;

  return { month: number, ...trips, total };
}

// Janeiro é o mês mais cheio (10 viagens), março não tem viagens
function makeChart() {
  return statisticsChart({
    months: [
      month(1, { completed: 6, cancelled: 3, in_progress: 1 }),
      month(2, { completed: 5 }),
      month(3),
    ],
    monthNames,
    statuses,
  });
}

describe("statisticsChart", () => {
  describe("bars with all the trips", () => {
    it("shows the total of each month, with the short name of the month", () => {
      const bars = makeChart().bars;

      expect(bars.map((bar) => bar.shortName)).toEqual(["Jan", "Fev", "Mar"]);
      expect(bars.map((bar) => bar.value)).toEqual([10, 5, 0]);
    });

    it("scales the heights by the fullest month and stacks cancelled on top", () => {
      const januaryBar = makeChart().bars[0];

      expect(januaryBar.segments).toEqual([
        { key: "cancelled", colorClass: "bg-status-cancelled", height: 54 },
        { key: "in_progress", colorClass: "bg-status-in-progress", height: 18 },
        { key: "completed", colorClass: "bg-status-completed", height: 108 },
      ]);
    });

    it("leaves a month without trips with no segments", () => {
      const emptyMonthBar = makeChart().bars[2];

      expect(emptyMonthBar.value).toBe(0);
      expect(emptyMonthBar.segments).toEqual([]);
    });
  });

  describe("choosing a status", () => {
    it("starts with all the trips and goes back to them when 'all' is chosen", () => {
      const chart = makeChart();

      expect(chart.isChosen("all")).toBe(true);

      chart.choose("completed");
      expect(chart.isChosen("all")).toBe(false);
      expect(chart.isChosen("completed")).toBe(true);

      chart.choose("all");
      expect(chart.bars[0].value).toBe(10);
    });

    it("shows only that status, scaled by the fullest month of that status", () => {
      const chart = makeChart();

      chart.choose("completed");

      expect(chart.bars.map((bar) => bar.value)).toEqual([6, 5, 0]);
      expect(chart.bars[0].segments).toEqual([
        { key: "completed", colorClass: "bg-status-completed", height: 180 },
      ]);
      expect(chart.bars[1].segments[0].height).toBe(150);
    });

    it("keeps the bars empty when the chosen status has no trips in the year", () => {
      const chart = makeChart();

      chart.choose("scheduled");

      expect(chart.bars.map((bar) => bar.value)).toEqual([0, 0, 0]);
      expect(chart.bars.every((bar) => bar.segments.length === 0)).toBe(true);
    });
  });

  describe("legend", () => {
    it("lists every status, or only the chosen one", () => {
      const chart = makeChart();

      expect(chart.legend.map((status) => status.key)).toEqual([
        "scheduled",
        "in_progress",
        "completed",
        "cancelled",
      ]);

      chart.choose("cancelled");

      expect(chart.legend.map((status) => status.key)).toEqual(["cancelled"]);
    });
  });
});

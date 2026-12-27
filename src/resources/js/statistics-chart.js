const TALLEST_BAR_HEIGHT = 180; // altura em px da barra do mês mais cheio

const STACK_ORDER = ["cancelled", "scheduled", "in_progress", "completed"];

const SHORT_NAME_LENGTH = 3;

export default function statisticsChart({ months, monthNames, statuses }) {
  return {
    chosenStatus: "all",

    choose(status) {
      this.chosenStatus = status;
    },

    isChosen(status) {
      return this.chosenStatus === status;
    },

    // Os status que a legenda e as barras mostram agora
    get shownStatuses() {
      if (this.chosenStatus === "all") {
        return statuses;
      }

      return statuses.filter((status) => status.key === this.chosenStatus);
    },

    get legend() {
      return this.shownStatuses;
    },

    // Quantas viagens o mês mostra: todas ou só as do status escolhido
    tripsShownIn(monthStatistics) {
      if (this.chosenStatus === "all") {
        return monthStatistics.total;
      }

      return monthStatistics[this.chosenStatus];
    },

    get bars() {
      const counts = months.map((monthStatistics) =>
        this.tripsShownIn(monthStatistics),
      );
      const fullestMonth = Math.max(...counts, 1);

      return months.map((monthStatistics) => ({
        month: monthStatistics.month,
        shortName: monthNames[monthStatistics.month].slice(
          0,
          SHORT_NAME_LENGTH,
        ),
        value: this.tripsShownIn(monthStatistics),
        segments: this.segmentsOf(monthStatistics, fullestMonth),
      }));
    },

    // As fatias da barra do mês, de cima para baixo; status sem viagens ficam de fora
    segmentsOf(monthStatistics, fullestMonth) {
      const shownKeys = this.shownStatuses.map((status) => status.key);
      const segments = [];

      STACK_ORDER.forEach((key) => {
        const trips = monthStatistics[key];

        if (!shownKeys.includes(key) || trips === 0) {
          return;
        }

        const status = statuses.find((candidate) => candidate.key === key);

        segments.push({
          key,
          colorClass: status.colorClass,
          height: Math.round((trips / fullestMonth) * TALLEST_BAR_HEIGHT),
        });
      });

      return segments;
    },
  };
}

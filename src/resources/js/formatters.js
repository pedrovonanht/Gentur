// Formatação de CPF, telefone, CEP e data para a tela. Disponível nas views como $format (ver app.js).
// O banco guarda CPF, telefone e CEP só com números; aqui eles ganham a pontuação.
//
// As funções aceitam valor incompleto e não deixam pontuação sobrando no fim (048. vira 048),
// por isso servem de máscara enquanto a pessoa digita: apagar um caractere nunca "trava" no separador.
// Formatar um valor que já está formatado devolve o mesmo valor.

function onlyDigits(value, maxLength) {
  const digits = String(value ?? "").replace(/\D/g, "");

  return digits.slice(0, maxLength);
}

// 04824710006 → 048.247.100-06
function cpf(value) {
  const digits = onlyDigits(value, 11);

  if (digits.length <= 3) {
    return digits;
  }

  if (digits.length <= 6) {
    return `${digits.slice(0, 3)}.${digits.slice(3)}`;
  }

  if (digits.length <= 9) {
    return `${digits.slice(0, 3)}.${digits.slice(3, 6)}.${digits.slice(6)}`;
  }

  return `${digits.slice(0, 3)}.${digits.slice(3, 6)}.${digits.slice(6, 9)}-${digits.slice(9)}`;
}

// 53984492078 → (53) 98449-2078 e 5332221234 → (53) 3222-1234
function phone(value) {
  const digits = onlyDigits(value, 11);

  if (digits.length === 0) {
    return "";
  }

  if (digits.length <= 2) {
    return `(${digits}`;
  }

  const areaCode = digits.slice(0, 2);
  const number = digits.slice(2);

  if (number.length <= 4) {
    return `(${areaCode}) ${number}`;
  }

  // Celular tem 9 dígitos (5 antes do hífen); telefone fixo tem 8 (4 antes do hífen)
  const isMobile = digits.length === 11;
  const firstPartLength = isMobile ? 5 : 4;

  return `(${areaCode}) ${number.slice(0, firstPartLength)}-${number.slice(firstPartLength)}`;
}

// 96015190 → 96015-190
function zipCode(value) {
  const digits = onlyDigits(value, 8);

  if (digits.length <= 5) {
    return digits;
  }

  return `${digits.slice(0, 5)}-${digits.slice(5)}`;
}

// 2000-10-06 (formato do banco e do campo de data) → 06/10/2000
function date(value) {
  const parts = String(value ?? "").split("-");

  if (parts.length !== 3) {
    return "";
  }

  const [year, month, day] = parts;

  return `${day}/${month}/${year}`;
}

// As datas do sistema são mostradas no horário de São Paulo (o servidor guarda em UTC)
const LOCAL_TIMEZONE = "America/Sao_Paulo";
const MILLISECONDS_PER_MINUTE = 60 * 1000;
const MINUTES_PER_HOUR = 60;
const MINUTES_PER_DAY = 24 * MINUTES_PER_HOUR;
const MILLISECONDS_PER_DAY = MINUTES_PER_DAY * MILLISECONDS_PER_MINUTE;

// O dia de calendário de São Paulo, como número de dias, para comparar "hoje" com "ontem"
function localDayNumber(moment) {
  const parts = new Intl.DateTimeFormat("en-CA", {
    timeZone: LOCAL_TIMEZONE,
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
  }).formatToParts(moment);

  const year = Number(parts.find((part) => part.type === "year").value);
  const month = Number(parts.find((part) => part.type === "month").value);
  const day = Number(parts.find((part) => part.type === "day").value);

  return Date.UTC(year, month - 1, day) / MILLISECONDS_PER_DAY;
}

// 2026-12-25T11:00:00-03:00 → "25 dez"
function dayAndMonth(moment) {
  const parts = new Intl.DateTimeFormat("pt-BR", {
    timeZone: LOCAL_TIMEZONE,
    day: "numeric",
    month: "short",
  }).formatToParts(moment);

  const day = parts.find((part) => part.type === "day").value;
  const monthWithDot = parts.find((part) => part.type === "month").value;
  const month = monthWithDot.replace(".", "");

  return `${day} ${month}`;
}

// Data com horário (ISO 8601) → "agora", "há 5 min", "há 2 h", "ontem" ou "25 dez".
// "now" existe para os testes fixarem o momento atual.
function timeAgo(isoDate, now = new Date()) {
  const moment = new Date(isoDate);

  if (Number.isNaN(moment.getTime())) {
    return "";
  }

  const minutesAgo = Math.floor(
    (now.getTime() - moment.getTime()) / MILLISECONDS_PER_MINUTE,
  );

  if (minutesAgo < 1) {
    return "agora";
  }

  if (minutesAgo < MINUTES_PER_HOUR) {
    return `há ${minutesAgo} min`;
  }

  if (minutesAgo < MINUTES_PER_DAY) {
    return `há ${Math.floor(minutesAgo / MINUTES_PER_HOUR)} h`;
  }

  const daysAgo = localDayNumber(now) - localDayNumber(moment);

  if (daysAgo === 1) {
    return "ontem";
  }

  return dayAndMonth(moment);
}

export default { cpf, phone, zipCode, date, timeAgo };

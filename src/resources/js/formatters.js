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

export default { cpf, phone, zipCode, date };

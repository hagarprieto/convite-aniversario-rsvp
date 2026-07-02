<?php
/**
 * Gerador de payload PIX (EMV QR Code – Pix BR.GOV.BCB.PIX)
 * Spec: Banco Central do Brasil – Manual de Padronização do PIX.
 */

/**
 * Gera o payload completo do QR Code PIX, pronto para ser encodado.
 *
 * @param string     $pixKey       Chave PIX (e-mail, CPF, telefone, aleatória)
 * @param string     $merchantName Nome do recebedor (máx 25 chars, ASCII)
 * @param string     $merchantCity Cidade do recebedor (máx 15 chars, ASCII)
 * @param float|null $amount       Valor (null = sem valor definido)
 * @param string     $txid         Identificador da transação (default "***")
 */
function generatePixPayload(
    string $pixKey,
    string $merchantName,
    string $merchantCity,
    ?float $amount = null,
    string $txid   = '***'
): string {
    // Sanitize ASCII (EMV não suporta acentos)
    $merchantName = mb_substr(_stripAccents($merchantName), 0, 25);
    $merchantCity = mb_substr(_stripAccents($merchantCity), 0, 15);

    /* ---- Campo 26 – Merchant Account Information ---- */
    $gui      = _emv('00', 'BR.GOV.BCB.PIX');
    $keyField = _emv('01', $pixKey);
    $field26  = _emv('26', $gui . $keyField);

    /* ---- Montagem do payload ---- */
    $p  = _emv('00', '01');   // Payload Format Indicator
    $p .= $field26;
    $p .= _emv('52', '0000'); // Merchant Category Code
    $p .= _emv('53', '986');  // Transaction Currency (BRL)

    if ($amount !== null && $amount > 0) {
        $p .= _emv('54', number_format($amount, 2, '.', ''));
    }

    $p .= _emv('58', 'BR');                 // Country Code
    $p .= _emv('59', $merchantName);        // Merchant Name
    $p .= _emv('60', $merchantCity);        // Merchant City
    $p .= _emv('62', _emv('05', $txid));    // Additional Data Field (Reference Label)

    /* ---- Campo 63 – CRC16 ---- */
    $p .= '6304';
    $p .= _crc16($p);

    return $p;
}

/* ─── Helpers internos ──────────────────────────────────────────────────────── */

/** Constrói um campo EMV: ID (2) + comprimento (2) + valor. */
function _emv(string $id, string $value): string {
    return $id . sprintf('%02d', strlen($value)) . $value;
}

/** CRC-16/CCITT-FALSE sobre a string inteira. */
function _crc16(string $str): string {
    $crc = 0xFFFF;
    for ($i = 0, $len = strlen($str); $i < $len; $i++) {
        $crc ^= ord($str[$i]) << 8;
        for ($j = 0; $j < 8; $j++) {
            $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
            $crc &= 0xFFFF;
        }
    }
    return strtoupper(sprintf('%04X', $crc));
}

/** Remove acentos e caracteres não-ASCII. */
function _stripAccents(string $str): string {
    $from = mb_str_split('àáâãäåæçèéêëìíîïñòóôõöøùúûüýÿÀÁÂÃÄÅÆÇÈÉÊËÌÍÎÏÑÒÓÔÕÖØÙÚÛÜÝ');
    $to   = mb_str_split('aaaaaaaceeeeiiiinoooooosuuuuyyAAAAAAACEEEEIIIINOOOOOOSUUUUY');
    return str_replace($from, $to, $str);
}

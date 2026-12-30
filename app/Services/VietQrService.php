<?php

namespace App\Services;

/** Builds the EMVCo payload of a VietQR (NAPAS 247, transfer to account). */
class VietQrService
{
    public function payload(string $bankBin, string $account, int $amount, string $note): string
    {
        $beneficiary = $this->field('00', $bankBin) . $this->field('01', $account);

        $merchant = $this->field('00', 'A000000727')
            . $this->field('01', $beneficiary)
            . $this->field('02', 'QRIBFTTA');

        $payload = $this->field('00', '01')
            . $this->field('01', '12') // dynamic QR: carries an amount
            . $this->field('38', $merchant)
            . $this->field('53', '704') // VND
            . $this->field('54', (string) $amount)
            . $this->field('58', 'VN')
            . $this->field('62', $this->field('08', $note))
            . '6304';

        return $payload . $this->crc16($payload);
    }

    private function field(string $id, string $value): string
    {
        return $id . str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT) . $value;
    }

    /** CRC-16/CCITT-FALSE. */
    public function crc16(string $data): string
    {
        $crc = 0xFFFF;
        for ($i = 0, $length = strlen($data); $i < $length; $i++) {
            $crc ^= ord($data[$i]) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return sprintf('%04X', $crc);
    }
}

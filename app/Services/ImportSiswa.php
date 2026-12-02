<?php

namespace App\Services;

use App\Models\Student;
use App\Support\DataSiswa;
use App\Support\PesanMaster;
use DateTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ImportSiswa
{
    private const MAX_ROWS = 1000;

    // Semua baris diperiksa dulu. Satu saja salah, tidak ada yang disimpan.
    public function run(string $path): int
    {
        $rows = $this->read($path);
        $errors = [];
        $valid = [];
        $seen = ['nis' => [], 'nisn' => []];
        $rules = array_intersect_key(DataSiswa::rules(), array_flip(DataSiswa::CSV));

        foreach ($rows as $line => $row) {
            $validator = Validator::make($row, $rules, PesanMaster::semua(), DataSiswa::labels());

            foreach ($validator->errors()->all() as $message) {
                $errors[] = "Baris $line: $message";
            }

            foreach (['nis', 'nisn'] as $key) {
                if ($row[$key] === null) {
                    continue;
                }
                if (isset($seen[$key][$row[$key]])) {
                    $errors[] = "Baris $line: ".strtoupper($key).' sama dengan baris '.$seen[$key][$row[$key]].'.';
                }
                $seen[$key][$row[$key]] = $line;
            }

            $valid[] = $row;
        }

        if ($errors) {
            throw ValidationException::withMessages(['file' => array_slice($errors, 0, 20)]);
        }

        DB::transaction(function () use ($valid) {
            foreach ($valid as $row) {
                Student::create($row + ['status' => 'aktif']);
            }
        });

        return count($valid);
    }

    private function read(string $path): array
    {
        $handle = fopen($path, 'r');
        $first = (string) fgets($handle);
        // Excel berbahasa Indonesia umumnya memakai titik koma.
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv(rtrim($first, "\r\n"), $delimiter, '"', ''));

        if ($header !== array_keys(DataSiswa::CSV)) {
            fclose($handle);
            $this->fail('Judul kolom tidak sesuai. Unduh dan pakai templat yang disediakan.');
        }

        $rows = [];
        $line = 1;

        while (($values = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $line++;

            if (trim(implode('', $values)) === '') {
                continue;
            }

            if (count($values) !== count($header) || ! mb_check_encoding(implode('', $values), 'UTF-8')) {
                fclose($handle);
                $this->fail("Baris $line rusak. Simpan file sebagai CSV UTF-8 dengan 10 kolom.");
            }

            $row = [];
            foreach (array_values(DataSiswa::CSV) as $i => $column) {
                $value = trim($values[$i]);
                // Hilangkan tanda petik pengaman yang ditambahkan saat export.
                $value = preg_replace('/^\'(?=[=+\-@])/', '', $value);
                $row[$column] = $value === '' ? null : $value;
            }

            $row['gender'] = $row['gender'] === null ? null : strtoupper($row['gender']);
            $row['birth_date'] = $this->date($row['birth_date']);
            $rows[$line] = $row;

            if (count($rows) > self::MAX_ROWS) {
                fclose($handle);
                $this->fail('Maksimal '.self::MAX_ROWS.' baris per file.');
            }
        }

        fclose($handle);

        if (! $rows) {
            $this->fail('File tidak berisi data.');
        }

        return $rows;
    }

    // Menerima 2013-05-31 atau 31/05/2013. Selain itu dibiarkan agar ditolak validasi.
    private function date(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y'] as $format) {
            $date = DateTime::createFromFormat('!'.$format, $value);

            if ($date && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return 'tidak-valid';
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}

<?php
declare(strict_types=1);

namespace App\Helpers;

use Core\Database;

class Validator {
    protected array $errors = [];

    public function validate(array $data, array $rules): bool {
        $this->errors = [];

        foreach ($rules as $field => $ruleString) {
            $ruleList = explode('|', $ruleString);
            $value = trim((string) ($data[$field] ?? ''));

            foreach ($ruleList as $rule) {
                if ($rule === 'required' && $value === '') {
                    $this->addError($field, "Kolom " . self::formatFieldName($field) . " wajib diisi.");
                    break;
                }

                if ($rule === 'email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "Format email tidak valid.");
                }

                if (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (strlen($value) < $min) {
                        $this->addError($field, "Kolom " . self::formatFieldName($field) . " minimal {$min} karakter.");
                    }
                }

                if (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if (strlen($value) > $max) {
                        $this->addError($field, "Kolom " . self::formatFieldName($field) . " maksimal {$max} karakter.");
                    }
                }

                if (str_starts_with($rule, 'matches:')) {
                    $targetField = substr($rule, 8);
                    $targetVal = trim((string) ($data[$targetField] ?? ''));
                    if ($value !== $targetVal) {
                        $this->addError($field, "Konfirmasi tidak cocok.");
                    }
                }

                if (str_starts_with($rule, 'unique:')) {
                    [$table, $column] = explode(',', substr($rule, 7));
                    try {
                        $db = Database::getInstance()->getConnection();
                        if (strtolower(trim($column)) === 'email') {
                            $stmt = $db->prepare("SELECT COUNT(*) FROM {$table} WHERE LOWER({$column}) = LOWER(:val)");
                        } else {
                            $stmt = $db->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} = :val");
                        }
                        $stmt->execute(['val' => $value]);
                        if ((int) $stmt->fetchColumn() > 0) {
                            $this->addError($field, self::formatFieldName($field) . " sudah terdaftar di sistem.");
                        }
                    } catch (\Exception $e) {
                        // Jika koneksi DB belum siap
                    }
                }
            }
        }

        return empty($this->errors);
    }

    private function addError(string $field, string $message): void {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    public function getErrors(): array {
        return $this->errors;
    }

    public function getFirstError(string $field): ?string {
        return $this->errors[$field] ?? null;
    }

    private static function formatFieldName(string $field): string {
        return ucwords(str_replace('_', ' ', $field));
    }
}

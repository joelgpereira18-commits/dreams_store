<?php
// desencript.php — Compatível com AES-256-CBC Puro (sem Base64)
require_once 'encryption.php';

class UniversalDecrypt {
    private static $encrypted_fields = [
        'clientes' => ['telefone', 'endereco', 'codigo_postal'],
        'enderecos_cliente' => [
            'morada',
            'codigo_postal', 
            'localidade',
            'pais',
            'telefone_contacto'
        ],
        'cartoescliente' => [
            'numero_cartao',
            'nome_titular',
            'cvv',
            'operadora'
        ],
        'mbwaycliente' => [
            'telefone',
            'nome_titular'
        ],
        'paypalcliente' => [
            'email_paypal',
            'nome_titular'
        ]
    ];

    public static function decrypt_field($encrypted_data) {
        // ⚠️ Pode vir binário — garantir que não há corrupção de encoding
        if (!is_string($encrypted_data)) {
            return $encrypted_data;
        }
        return decrypt_data($encrypted_data);
    }

    public static function decrypt_row($row, $table_name = null) {
        if (!is_array($row)) return $row;

        $decrypted_row = [];

        foreach ($row as $field => $value) {
            if ($table_name && isset(self::$encrypted_fields[$table_name])) {
                if (in_array($field, self::$encrypted_fields[$table_name])) {
                    $decrypted_row[$field] = self::decrypt_field($value);
                } else {
                    $decrypted_row[$field] = $value;
                }
            } else {
                $decrypted_row[$field] = self::decrypt_field($value);
            }
        }

        return $decrypted_row;
    }

    public static function decrypt_resultset($rows, $table_name = null) {
        if (!is_array($rows)) return $rows;

        $decrypted_results = [];
        foreach ($rows as $row) {
            $decrypted_results[] = self::decrypt_row($row, $table_name);
        }

        return $decrypted_results;
    }
}

// 🔓 Funções globais (atalhos)
function decrypt_field($data) {
    return UniversalDecrypt::decrypt_field($data);
}

function decrypt_row($row, $table_name = null) {
    return UniversalDecrypt::decrypt_row($row, $table_name);
}

function decrypt_resultset($rows, $table_name = null) {
    return UniversalDecrypt::decrypt_resultset($rows, $table_name);
}

// Security: No direct access test code in production
?>


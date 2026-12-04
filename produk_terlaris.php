<?php
/**
 * Helper urutan produk berdasarkan jumlah unit yang terjual.
 *
 * Dipakai Home.php dan landing.php agar menu paling laris selalu tampil
 * lebih dulu. Pesanan yang dibatalkan tidak dihitung.
 */

if (!function_exists('sql_jumlah_terjual')) {
    /**
     * Subquery korelasi: total unit terjual untuk satu produk.
     *
     * @param string $alias Alias tabel products pada query pemanggil.
     */
    function sql_jumlah_terjual(string $alias = 'products'): string
    {
        $alias = preg_replace('/[^a-zA-Z0-9_]/', '', $alias);
        if ($alias === '') {
            $alias = 'products';
        }

        return "(SELECT COALESCE(SUM(oi.jumlah), 0)
                 FROM order_items oi
                 JOIN orders o ON o.orderid = oi.orderid
                 WHERE oi.productid = {$alias}.productid
                   AND o.status <> 'dibatalkan')";
    }
}

if (!function_exists('sql_urut_terlaris')) {
    /**
     * Ekspresi ORDER BY: terlaris lebih dulu, lalu produk terbaru.
     */
    function sql_urut_terlaris(string $alias = 'products'): string
    {
        $alias = preg_replace('/[^a-zA-Z0-9_]/', '', $alias);
        if ($alias === '') {
            $alias = 'products';
        }

        return sql_jumlah_terjual($alias) . " DESC, {$alias}.productid DESC";
    }
}

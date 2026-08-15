<?php

declare(strict_types=1);

namespace App\Services\Import\WordPress;

use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * WordPress veritabanindan yalnizca SELECT ile goruntu alir.
 */
class DatabaseWordPressLoader
{
    public function load(string $connection): WordPressDump
    {
        $db = DB::connection($connection);

        $posts = [];
        foreach ($db->table('posts')->whereIn('post_type', [
            'product', 'product_variation', 'page', 'post', 'attachment', 'nav_menu_item', 'shop_coupon',
        ])->whereNotIn('post_status', ['trash', 'auto-draft'])->get() as $row) {
            $posts[(int) $row->ID] = $this->row($row);
        }

        $postMeta = [];
        if ($posts !== []) {
            foreach ($db->table('postmeta')->whereIn('post_id', array_keys($posts))->get() as $row) {
                $postMeta[(int) $row->post_id][(string) $row->meta_key] = (string) $row->meta_value;
            }
        }

        $terms = [];
        foreach ($db->table('terms')->get() as $row) {
            $terms[(int) $row->term_id] = $this->row($row);
        }

        $termTaxonomies = [];
        foreach ($db->table('term_taxonomy')->get() as $row) {
            $termTaxonomies[(int) $row->term_taxonomy_id] = $this->row($row);
        }

        $termRelationships = [];
        foreach ($db->table('term_relationships')->get() as $row) {
            $termRelationships[] = [
                'object_id' => (int) $row->object_id,
                'term_taxonomy_id' => (int) $row->term_taxonomy_id,
            ];
        }

        $termMeta = [];
        foreach ($db->table('termmeta')->get() as $row) {
            $termMeta[(int) $row->term_id][(string) $row->meta_key] = (string) $row->meta_value;
        }

        $users = [];
        foreach ($db->table('users')->get() as $row) {
            $users[(int) $row->ID] = $this->row($row);
        }

        $userMeta = [];
        foreach ($db->table('usermeta')->get() as $row) {
            $userMeta[(int) $row->user_id][(string) $row->meta_key] = (string) $row->meta_value;
        }

        $orders = [];
        $orderAddresses = [];
        $orderItems = [];
        $orderItemMeta = [];

        if ($this->tableExists($db, 'wc_orders')) {
            foreach ($db->table('wc_orders')->get() as $row) {
                $orders[(int) $row->id] = $this->row($row);
            }

            if ($this->tableExists($db, 'wc_order_addresses')) {
                foreach ($db->table('wc_order_addresses')->get() as $row) {
                    $orderAddresses[(int) $row->order_id][] = $this->row($row);
                }
            }

            if ($this->tableExists($db, 'woocommerce_order_items')) {
                foreach ($db->table('woocommerce_order_items')->get() as $row) {
                    $id = (int) $row->order_item_id;
                    $orderId = (int) $row->order_id;
                    $orderItems[$orderId][] = $this->row($row);

                    foreach ($db->table('woocommerce_order_itemmeta')->where('order_item_id', $id)->get() as $meta) {
                        $orderItemMeta[$id][(string) $meta->meta_key] = (string) $meta->meta_value;
                    }
                }
            }
        }

        $redirections = [];
        if ($this->tableExists($db, 'rank_math_redirections')) {
            foreach ($db->table('rank_math_redirections')->where('status', 'active')->get() as $row) {
                $redirections[] = $this->row($row);
            }
        }

        $options = [];
        foreach ($db->table('options')->where(function ($query): void {
            $query->whereIn('option_name', [
                'permalink_structure', 'woocommerce_permalinks', 'blogname',
                'blogdescription', 'show_on_front', 'page_on_front',
            ])->orWhere('option_name', 'like', 'theme_mods_%');
        })->get() as $row) {
            $options[(string) $row->option_name] = WordPressDump::maybeUnserialize($row->option_value);
        }

        $attributeTaxonomies = [];
        if ($this->tableExists($db, 'woocommerce_attribute_taxonomies')) {
            foreach ($db->table('woocommerce_attribute_taxonomies')->get() as $row) {
                $attributeTaxonomies[] = $this->row($row);
            }
        }

        return new WordPressDump(
            posts: $posts,
            postMeta: $postMeta,
            terms: $terms,
            termTaxonomies: $termTaxonomies,
            termRelationships: $termRelationships,
            termMeta: $termMeta,
            users: $users,
            userMeta: $userMeta,
            orders: $orders,
            orderAddresses: $orderAddresses,
            orderItems: $orderItems,
            orderItemMeta: $orderItemMeta,
            redirections: $redirections,
            options: $options,
            attributeTaxonomies: $attributeTaxonomies,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function row(stdClass $row): array
    {
        return (array) $row;
    }

    private function tableExists(\Illuminate\Database\Connection $db, string $table): bool
    {
        try {
            $db->table($table)->limit(1)->get();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}

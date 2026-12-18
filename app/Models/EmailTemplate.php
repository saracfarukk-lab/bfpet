<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'key', 'name', 'subject', 'preheader', 'title', 'body',
    'body_is_html', 'button_label', 'button_url', 'footer_note', 'settings', 'active',
])]
class EmailTemplate extends Model
{
    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'active' => 'boolean',
            'body_is_html' => 'boolean',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function defaults(): array
    {
        return [
            'order_confirmation' => [
                'name' => 'Sipariş alındı',
                'subject' => 'Siparişiniz alındı — {{order_number}}',
                'preheader' => 'Siparişiniz '.config('kosar.site.organization_name').' tarafından kaydedildi.',
                'title' => 'Siparişiniz alındı',
                'body' => "Merhaba {{customer_name}},\n\n{{order_number}} numaralı siparişiniz başarıyla kaydedildi. Toplam tutar: {{total}}.\n\nDurum: {{status}}",
                'button_label' => null,
                'button_url' => null,
                'footer_note' => 'Bu e-posta sipariş işleminizle ilgili otomatik olarak gönderilmiştir.',
                'settings' => ['show_items' => true],
            ],
            'order_status_updated' => [
                'name' => 'Sipariş durumu güncellendi',
                'subject' => 'Sipariş durumunuz güncellendi — {{order_number}}',
                'preheader' => 'Siparişinizin güncel durumunu görüntüleyin.',
                'title' => 'Sipariş durumunuz güncellendi',
                'body' => "Merhaba {{customer_name}},\n\n{{order_number}} numaralı siparişinizin güncel durumu: {{status}}.",
                'button_label' => null,
                'button_url' => null,
                'footer_note' => 'Durum güncellemeleri panelden işlendikçe bilgilendirilirsiniz.',
                'settings' => ['show_items' => true],
            ],
            'payment_reminder' => [
                'name' => 'Ödeme hatırlatması',
                'subject' => 'Siparişiniz için ödeme bekleniyor — {{order_number}}',
                'preheader' => 'Siparişinizi tamamlamak için güvenli ödeme sayfasına dönebilirsiniz.',
                'title' => 'Ödemeniz henüz tamamlanmadı',
                'body' => "Merhaba {{customer_name}},\n\n{{order_number}} numaralı siparişiniz kaydedildi ancak ödeme henüz alınmadı. Toplam tutar: {{total}}.\n\nAşağıdaki bağlantıdan ödemeyi tamamlayabilirsiniz.",
                'button_label' => 'Ödemeyi tamamla',
                'button_url' => '{{payment_url}}',
                'footer_note' => 'Ödeme tamamlandığında sipariş onay e-postası ayrıca gönderilecektir.',
                'settings' => ['show_items' => true],
            ],
            'campaign_default' => [
                'name' => 'Kampanya duyurusu',
                'subject' => '{{campaign_title}}',
                'preheader' => config('kosar.site.organization_name').' kampanya ve duyuruları.',
                'title' => '{{campaign_title}}',
                'body' => "Merhaba,\n\n".config('kosar.site.organization_name')." kampanya ve duyurularını sizinle paylaşmaktan mutluluk duyarız.",
                'button_label' => 'Detayları incele',
                'button_url' => config('app.url'),
                'footer_note' => 'Bu e-postayı '.config('kosar.site.organization_name').' bültenine abone olduğunuz için aldınız.',
                'settings' => [],
            ],
        ];
    }

    public static function ensureDefaults(): void
    {
        foreach (self::defaults() as $key => $data) {
            self::query()->firstOrCreate(['key' => $key], ['key' => $key, ...$data]);
        }
    }

    public function render(string $field, array $params): string
    {
        $value = (string) ($this->{$field} ?? '');

        foreach ($params as $key => $replacement) {
            $value = str_replace('{{'.$key.'}}', (string) $replacement, $value);
        }

        return $value;
    }
}

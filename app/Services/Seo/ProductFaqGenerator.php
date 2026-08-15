<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Product;

/**
 * KSV / ev tipi urunlerde panel FAQ bos ise MU-plugin sablonunu kullanir.
 *
 * @phpstan-type FaqItem array{question: string, answer: string}
 */
class ProductFaqGenerator
{
    /**
     * @return list<FaqItem>
     */
    public function items(Product $product): array
    {
        $stored = $this->stored($product);

        if ($stored !== []) {
            return $stored;
        }

        return $this->generated($product);
    }

    /**
     * @return list<FaqItem>
     */
    private function stored(Product $product): array
    {
        $items = [];

        foreach ($product->faq ?? [] as $row) {
            $question = trim((string) ($row['question'] ?? ''));
            $answer = trim((string) ($row['answer'] ?? ''));

            if ($question === '' || $answer === '') {
                continue;
            }

            $items[] = ['question' => $question, 'answer' => $answer];
        }

        return $items;
    }

    /**
     * @return list<FaqItem>
     */
    private function generated(Product $product): array
    {
        $name = $product->name;
        $slug = $product->slug;
        $haystack = $slug.' '.$name;

        $isKsv = stripos($haystack, 'ksv') !== false;
        $isEv = stripos($haystack, 'silent') !== false
            || stripos($haystack, 'aeromini') !== false
            || stripos($haystack, 'aero mini') !== false;

        if (! $isKsv && ! $isEv) {
            return [];
        }

        $categoryUrl = CanonicalUrl::absolute('/urun-kategori/vantilator/');
        $sanayiUrl = CanonicalUrl::absolute((string) config('kosar.seo.pillar.sanayi_category'));

        $area = $isKsv
            ? "{$name} sanayi ve ticari alanlarda (atölye, depo, mağaza, bekleme salonu) sürekli hava sirkülasyonu için tasarlanmıştır. Alan m² ve tavan yüksekliğine göre model seçimi için sanayi tipi vantilatör kategorisine bakın."
            : "{$name} ev tipi kullanım için uygundur; yatak odası, salon ve ofis gibi alanlarda sessiz veya orta debi ihtiyacına göre tercih edilir.";

        $isWall = str_contains($slug, '-d') || str_contains($slug, 'duvar') || str_contains($slug, 'dk');

        $install = $isKsv
            ? ($isWall
                ? 'Duvar tipi modeller uygun ankraj ile duvara sabitlenir; elektrik bağlantısı yetkili elektrikçi ile yapılmalıdır. Ürün sayfasındaki teknik ölçüleri kontrol edin.'
                : 'Ayaklı modeller kurulum gerektirmeden prize takılarak kullanılır; düz ve sabit zemine yerleştirin, kabloyu geçiş yollarından uzak tutun.')
            : 'Ev tipi modeller kurulum gerektirmez; düz zemine yerleştirip prize takmanız yeterlidir.';

        $price = 'Bu sayfadaki fiyat ve stok anlıktır. Tüm modelleri karşılaştırmak için <a href="'.$categoryUrl.'">vantilatör fiyatları</a> kategorisine bakın'
            .($isKsv ? ' veya <a href="'.$sanayiUrl.'">sanayi tipi vantilatör</a> listesini inceleyin.' : '.');

        return [
            ['question' => $name.' hangi alanlar için uygundur?', 'answer' => $area],
            ['question' => 'Montaj ve kurulum nasıl yapılır?', 'answer' => $install],
            ['question' => 'Garanti süresi nedir?', 'answer' => 'Koşar Grup resmi mağazasından alınan modellerde 2 yıl garanti geçerlidir. Fatura ve ürün seri bilgilerini saklayın.'],
            ['question' => 'Güncel fiyat ve stok nerede?', 'answer' => $price],
        ];
    }
}

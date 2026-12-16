<p>Merhaba {{ $customerName }},</p>
<p>{{ $companyName ? $companyName.' adına yaptığınız' : 'Yaptığınız' }} bayi başvurusu onaylandı.</p>
<p>Artık hesabınıza giriş yaparak bayi fiyatlarını görebilir ve 7/24 sipariş verebilirsiniz.</p>
<p><a href="{{ $loginUrl }}">Bayi girişi için tıklayın</a>.</p>

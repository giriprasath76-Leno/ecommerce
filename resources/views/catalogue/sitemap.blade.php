<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc>{{ $home }}</loc></url>
  @foreach($products as $productUrl)
      <url><loc>{{ $productUrl }}</loc></url>
  @endforeach
</urlset>

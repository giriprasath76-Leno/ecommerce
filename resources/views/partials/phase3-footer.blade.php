<footer class="sf-footer">
    <div class="sf-wrap">
        <div class="sf-footer-main">
            <div class="sf-footer-intro">
                <a class="sf-brand" href="{{ route('home') }}">
                    <span class="sf-brand-mark" aria-hidden="true"></span>
                    <span>Jewellery Studio</span>
                </a>
                <p>A collection preview exploring the shapes, light and textures of jewellery.</p>
            </div>
            <nav aria-label="Footer navigation" class="sf-footer-links">
                <a href="{{ route('collections.index') }}">All jewellery</a>
                <a href="{{ route('home') }}#craft">Craft &amp; care</a>
                <a href="{{ route('support.show') }}">Support &amp; appointments</a>
                <a href="{{ route('account') }}">Customer account</a>
                <a href="{{ route('admin') }}">Staff portal</a>
            </nav>
        </div>
        <div class="sf-footer-base">
            <p>Illustrative designs shown for review.</p>
            <button type="button" data-motion-toggle aria-pressed="false" hidden>Reduce motion</button>
        </div>
    </div>
</footer>

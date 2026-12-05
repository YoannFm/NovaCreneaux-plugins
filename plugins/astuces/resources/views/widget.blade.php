{{-- Astuces « Le saviez-vous ? » : une a la fois, fleches pour passer aux autres. Variable : $tips (HTML echappe). Vide : rien. --}}
@if($tips !== [])
<div data-nc-astuces>
    @foreach($tips as $tip)
        <p class="mb-0" data-nc-astuce @if(! $loop->first) hidden @endif>{!! $tip !!}</p>
    @endforeach
    @if(count($tips) > 1)
    <div class="d-flex align-items-center justify-content-end gap-2 mt-3">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-nc-astuce-move="-1" aria-label="Astuce précédente"><i class="bi bi-chevron-left"></i></button>
        <span class="small text-muted" data-nc-astuce-count>1 / {{ count($tips) }}</span>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-nc-astuce-move="1" aria-label="Astuce suivante"><i class="bi bi-chevron-right"></i></button>
    </div>
    @endif
</div>
@once
<style>[data-nc-astuces] a { color: var(--accent-text); font-weight: 600; }</style>
<script>
document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-nc-astuce-move]');
    var box = button && button.closest('[data-nc-astuces]');
    if (!box) return;
    var tips = box.querySelectorAll('[data-nc-astuce]');
    var current = Array.prototype.findIndex.call(tips, function (tip) { return !tip.hidden; });
    var next = (current + Number(button.dataset.ncAstuceMove) + tips.length) % tips.length;
    tips[current].hidden = true;
    tips[next].hidden = false;
    box.querySelector('[data-nc-astuce-count]').textContent = (next + 1) + ' / ' + tips.length;
});
</script>
@endonce
@endif

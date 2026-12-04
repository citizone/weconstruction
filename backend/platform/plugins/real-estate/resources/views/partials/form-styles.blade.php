<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-3">
    @foreach ($styles->sortBy('name') as $style)
        <div class="col">
            <x-core::form.checkbox
                :label="$style->name"
                name="styles[]"
                :value="$style->id"
                :checked="in_array($style->id, $selectedStyles)"
            />
        </div>
    @endforeach
</div>

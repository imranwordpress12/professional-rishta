<div class="mb-3">
    <label class="form-label" for="story-title">Story Title</label>
    <input id="story-title" type="text" name="title" value="{{ old('title', $story?->title) }}" class="form-control" required maxlength="150">
</div>
<div class="mb-3">
    <label class="form-label" for="story-description">Story Description</label>
    <textarea id="story-description" name="description" rows="5" class="form-control" required maxlength="10000">{{ old('description', $story?->description) }}</textarea>
</div>
<div class="mb-3">
    <label class="form-label" for="couple-names">Couple's Names</label>
    <input id="couple-names" type="text" name="couple_names" value="{{ old('couple_names', $story?->couple_names) }}" class="form-control" required maxlength="200">
</div>
<div class="mb-3">
    <label class="form-label" for="story-photo">Photo (optional)</label>
    <input id="story-photo" type="file" name="photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="form-control">
</div>

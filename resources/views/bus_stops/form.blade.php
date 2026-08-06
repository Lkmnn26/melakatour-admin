<div class="fields">
    <div class="field"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $busStop['name'] ?? '') }}" required></div>
    <div class="field"><label for="location">Location</label><input id="location" name="location" value="{{ old('location', $busStop['location'] ?? '') }}" required></div>
    <div class="field"><label for="routeName">Route Name</label><input id="routeName" name="routeName" value="{{ old('routeName', $busStop['routeName'] ?? '') }}" required></div>
    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status" required>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(old('status', $busStop['status'] ?? 'Active') === $status)>{{ $status }}</option>
            @endforeach
        </select>
    </div>
    <div class="field"><label for="latitude">Latitude</label><input id="latitude" name="latitude" value="{{ old('latitude', $busStop['latitude'] ?? '') }}" required></div>
    <div class="field"><label for="longitude">Longitude</label><input id="longitude" name="longitude" value="{{ old('longitude', $busStop['longitude'] ?? '') }}" required></div>
    <div class="field full"><label for="description">Description</label><textarea id="description" name="description" required>{{ old('description', $busStop['description'] ?? '') }}</textarea></div>
</div>

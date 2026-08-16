window.branchMapPicker = (paths) => ({
    ...paths,
    map: null,
    marker: null,
    resizeObserver: null,
    query: '',
    results: [],
    loading: false,
    locating: false,
    mapLoading: true,
    mapError: '',
    message: '',
    messageType: 'info',
    highlightedIndex: -1,
    searchSequence: 0,

    init() {
        let attempts = 0;
        const boot = () => {
            attempts++;

            if (!window.L || !this.$refs.map || this.$refs.map.offsetWidth < 100) {
                if (attempts < 100) return window.setTimeout(boot, 100);
                this.mapLoading = false;
                this.mapError = 'تعذر تحميل الخريطة. حدّث الصفحة وحاول مرة أخرى.';
                return;
            }

            const savedLatitude = Number(this.$wire.get(this.latitudePath));
            const savedLongitude = Number(this.$wire.get(this.longitudePath));
            const hasSavedLocation = Number.isFinite(savedLatitude) && Number.isFinite(savedLongitude)
                && savedLatitude !== 0 && savedLongitude !== 0;
            const latitude = hasSavedLocation ? savedLatitude : 24.7136;
            const longitude = hasSavedLocation ? savedLongitude : 46.6753;
            this.query = this.$wire.get(this.addressPath) || '';

            if (this.$refs.map.__branchLeafletMap) this.$refs.map.__branchLeafletMap.remove();

            this.map = window.L.map(this.$refs.map).setView([latitude, longitude], hasSavedLocation ? 17 : 11);
            this.$refs.map.__branchLeafletMap = this.map;
            window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(this.map);

            if (hasSavedLocation) this.placeMarker(latitude, longitude, false);
            this.map.on('click', (event) => this.setLocation(event.latlng.lat, event.latlng.lng, true));
            this.resizeObserver = new ResizeObserver(() => this.map?.invalidateSize(false));
            this.resizeObserver.observe(this.$refs.map);
            this.mapLoading = false;
            [50, 150, 300, 600].forEach((delay) => window.setTimeout(() => this.map?.invalidateSize(false), delay));
        };

        this.$nextTick(boot);
    },

    destroy() {
        this.resizeObserver?.disconnect();
        this.map?.remove();
        this.map = null;
    },

    async search() {
        if (this.query.trim().length < 3) {
            this.results = [];
            return;
        }

        const sequence = ++this.searchSequence;
        this.loading = true;
        this.message = '';
        this.results = [];
        this.highlightedIndex = -1;

        try {
            const center = this.map?.getCenter();
            const url = new URL(this.searchUrl, window.location.origin);
            url.search = new URLSearchParams({
                q: this.query.trim(),
                ...(center ? { latitude: center.lat, longitude: center.lng } : {}),
            });
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const payload = response.ok ? await response.json() : { data: [] };
            if (sequence !== this.searchSequence) return;

            this.results = payload.data || [];
            if (!this.results.length) {
                this.messageType = 'warning';
                this.message = 'لم نجد جامعة بهذا الاسم. تأكد من الاسم أو اكتب اسمًا أقصر.';
            }
        } catch (error) {
            this.messageType = 'warning';
            this.message = 'تعذر الاتصال بخدمة الخريطة الآن. حاول مرة أخرى.';
        } finally {
            if (sequence === this.searchSequence) this.loading = false;
        }
    },

    moveHighlight(direction) {
        if (this.results.length) this.highlightedIndex = (this.highlightedIndex + direction + this.results.length) % this.results.length;
    },

    selectHighlightedOrSearch() {
        if (this.highlightedIndex >= 0 && this.results[this.highlightedIndex]) return this.selectResult(this.results[this.highlightedIndex]);
        this.search();
    },

    selectResult(result) {
        const latitude = Number(result.latitude);
        const longitude = Number(result.longitude);
        this.query = result.address;
        this.results = [];
        this.map?.setView([latitude, longitude], 17);
        this.setLocation(latitude, longitude, false, result.address);
        this.messageType = 'success';
        this.message = 'تم اختيار الجامعة وحفظ موقعها تلقائيًا. يمكنك تحريك العلامة إذا أردت تحديد بوابة الفرع بدقة.';
    },

    useCurrentLocation() {
        if (!navigator.geolocation) {
            this.messageType = 'warning';
            this.message = 'المتصفح لا يدعم تحديد الموقع. استخدم البحث أو الخريطة.';
            return;
        }

        this.locating = true;
        navigator.geolocation.getCurrentPosition((position) => {
            this.map?.setView([position.coords.latitude, position.coords.longitude], 17);
            this.setLocation(position.coords.latitude, position.coords.longitude, true);
            this.locating = false;
        }, () => {
            this.messageType = 'warning';
            this.message = 'تعذر تحديد موقعك. اسمح للموقع من إعدادات المتصفح أو استخدم البحث.';
            this.locating = false;
        }, { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 });
    },

    placeMarker(latitude, longitude, draggable = true) {
        if (this.marker) return this.marker.setLatLng([latitude, longitude]);
        this.marker = window.L.marker([latitude, longitude], { draggable }).addTo(this.map);
        this.marker.on('dragend', () => {
            const position = this.marker.getLatLng();
            this.setLocation(position.lat, position.lng, true);
        });
    },

    async setLocation(latitude, longitude, reverseAddress = false, address = null) {
        this.placeMarker(latitude, longitude);
        this.$wire.set(this.latitudePath, Number(latitude.toFixed(7)), false);
        this.$wire.set(this.longitudePath, Number(longitude.toFixed(7)), false);
        this.$wire.set(this.mapStatePath, `${latitude},${longitude}`, false);

        if (address) return this.$wire.set(this.addressPath, address, false);
        if (!reverseAddress) return;

        try {
            const url = new URL(this.reverseUrl, window.location.origin);
            url.search = new URLSearchParams({ latitude, longitude });
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const payload = response.ok ? await response.json() : { data: null };
            if (payload.data?.address) {
                this.query = payload.data.address;
                this.$wire.set(this.addressPath, payload.data.address, false);
                this.messageType = 'success';
                this.message = 'تم حفظ موقع الفرع والعنوان بنجاح.';
            }
        } catch (error) {
            this.messageType = 'warning';
            this.message = 'تم حفظ الموقع، لكن تعذر جلب العنوان تلقائيًا.';
        }
    },
});

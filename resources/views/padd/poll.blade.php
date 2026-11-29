<script>
    (function () {
        const url = @json($versionUrl);
        const version = @json($version);
        const briefingUrl = @json($briefingUrl);

        setInterval(async function () {
            try {
                const response = await fetch(url, {
                    cache: 'no-store',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });

                if (response.ok && (await response.json()).version !== version) {
                    window.location.href = briefingUrl;
                }
            } catch {
                // The PADD keeps its content while the server cannot be reached.
            }
        }, 5000);
    })();
</script>

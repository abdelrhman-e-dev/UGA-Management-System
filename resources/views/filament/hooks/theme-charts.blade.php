<script>
    (() => {
        window.filamentChartJsPlugins = window.filamentChartJsPlugins || [];

        const resolveToken = (value) => {
            if (typeof value !== 'string') {
                return value;
            }

            const match = value.match(/^var\((--[^)]+)\)$/);

            if (!match) {
                return value;
            }

            return getComputedStyle(document.documentElement)
                .getPropertyValue(match[1])
                .trim() || value;
        };

        const resolveColors = (value) => {
            if (Array.isArray(value)) {
                return value.map(resolveColors);
            }

            return resolveToken(value);
        };

        const colorKeys = [
            'backgroundColor',
            'borderColor',
            'pointBackgroundColor',
            'pointBorderColor',
            'hoverBackgroundColor',
            'hoverBorderColor',
        ];

        window.filamentChartJsPlugins.push({
            id: 'uga-theme-colors',
            beforeInit(chart) {
                chart.data.datasets = (chart.data.datasets || []).map((dataset) => {
                    const resolvedDataset = { ...dataset };

                    colorKeys.forEach((key) => {
                        if (key in dataset) {
                            resolvedDataset[key] = resolveColors(dataset[key]);
                        }
                    });

                    return resolvedDataset;
                });
            },
            beforeUpdate(chart) {
                (chart.data.datasets || []).forEach((dataset) => {
                    colorKeys.forEach((key) => {
                        if (key in dataset) {
                            dataset[key] = resolveColors(dataset[key]);
                        }
                    });
                });
            },
        });
    })();
</script>

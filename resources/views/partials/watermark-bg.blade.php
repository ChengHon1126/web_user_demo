<style>
    .watermark-bg {
        position: relative;
        background-repeat: repeat;
        background-position: 0 0;
    }
</style>
<script>
    window.initWatermark = function(container = document) {
        const watermark = document.body.getAttribute('data-watermark') || '';
        container.querySelectorAll('.watermark-bg').forEach(function (el) {
            const text = el.getAttribute('data-watermark') || watermark;
            const lines = text.split(',');
            let tspan = '';
            lines.forEach((line, i) => {
                tspan += `<tspan x="10" y="${65 + i*30}">${line}</tspan>`;
            });
            const svg = `
                <svg xmlns="http://www.w3.org/2000/svg" width="260" height="190">
                    <text font-size="20" fill="rgba(51,51,51,0.10)" font-family="微軟正黑體,Arial" transform="rotate(-30 100 100)">
                        ${tspan}
                    </text>
                </svg>
            `;
            const encoded = window.btoa(unescape(encodeURIComponent(svg)));
            el.style.backgroundImage = `url("data:image/svg+xml;base64,${encoded}")`;
        });
    };
    document.addEventListener('DOMContentLoaded', function () {
        window.initWatermark();
    });
</script>
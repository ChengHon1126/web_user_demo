// 財務數字格式化
export function formatCurrency(value, $decimalDigits = 0) {
    if (value === null || value === undefined || value === '') return '';
    const number = Number(value);
    if (isNaN(number)) return '';
    return number.toLocaleString('zh-TW', {
        minimumFractionDigits: $decimalDigits,
        maximumFractionDigits: $decimalDigits
    });
}

// 會計格式轉純數字
export function parseNumber(value) {
    if (value === null || value === undefined) return 0;
    const n = parseFloat(value.toString().replace(/,/g, ''));
    return isNaN(n) ? 0 : n;
}

// 百分比格式化
export function formatPercentage(value) {
    if (!value || value === 0) return '0.00%';
    return `${parseFloat(value).toFixed(2)}%`;
}

// 新台幣格式化（含NT$符號）
export function formatNTD(value) {
    if (!value || value === 0) return 'NT$0';
    return `NT$${new Intl.NumberFormat('zh-TW').format(value)}`;
}

// 日期時間格式化，並用 <br> 換行 (擴充輸入彈性)
export function formatDateTime(value, isBr = true) {
    if (value === null || value === undefined || value === '') return '-';

    let date = null;

    // 1. Date 物件
    if (value instanceof Date) {
        date = value;
    }
    // 2. 數字或可轉換數字 (時間戳) - 支援 10 位秒、13 位毫秒
    else if (typeof value === 'number' || (typeof value === 'string' && /^\d+$/.test(value.trim()))) {
        const num = Number(value);
        if (value.toString().length === 10) { // 秒
            date = new Date(num * 1000);
        } else if (value.toString().length === 13) { // 毫秒
            date = new Date(num);
        } else if (value.toString().length === 8) { // YYYYMMDD
            const y = value.toString().slice(0,4);
            const m = value.toString().slice(4,6);
            const d = value.toString().slice(6,8);
            date = new Date(`${y}-${m}-${d}T00:00:00`);
        } else if (value.toString().length === 14) { // YYYYMMDDHHmmss
            const str = value.toString();
            const y = str.slice(0,4); const m = str.slice(4,6); const d = str.slice(6,8);
            const hh = str.slice(8,10); const mi = str.slice(10,12); const ss = str.slice(12,14);
            date = new Date(`${y}-${m}-${d}T${hh}:${mi}:${ss}`);
        } else {
            date = new Date(num); // fallback
        }
    }
    // 3. 物件 { date: 'YYYY-MM-DD', time: 'HH:mm:ss' }
    else if (typeof value === 'object') {
        if (value.date || value.time) {
            const datePart = value.date || '';
            const timePart = value.time || '00:00:00';
            if (/^\d{4}-\d{2}-\d{2}$/.test(datePart) && /^\d{2}:\d{2}(:\d{2})?$/.test(timePart)) {
                const normalizedTime = timePart.length === 5 ? `${timePart}:00` : timePart;
                date = new Date(`${datePart}T${normalizedTime}`);
            }
        }
        // 若物件本身可序列化 (例如 dayjs/moment toJSON)，嘗試用 Date 解析其 toString()
        if (!date && value.toString) {
            const attempt = new Date(value.toString());
            if (!isNaN(attempt.getTime())) date = attempt;
        }
    }
    // 4. 字串各種格式
    else if (typeof value === 'string') {
        const trimmed = value.trim();
        // ISO 與標準格式
        if (/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+\-]\d{2}:?\d{2})?$/.test(trimmed)) {
            date = new Date(trimmed); // 原生 ISO
        }
        // "2025-10-29 14:35:12" -> 替換空白為 T
        else if (/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(trimmed)) {
            date = new Date(trimmed.replace(' ', 'T'));
        }
        // "2025/10/29 14:35:12" 支援斜線
        else if (/^\d{4}\/\d{2}\/\d{2} \d{2}:\d{2}:\d{2}$/.test(trimmed)) {
            const normalized = trimmed.replace(/\//g,'-').replace(' ', 'T');
            date = new Date(normalized);
        }
        // 只有日期 "2025-10-29" 或 "2025/10/29"
        else if (/^\d{4}[-\/]\d{2}[-\/]\d{2}$/.test(trimmed)) {
            const normalized = trimmed.replace(/\//g,'-');
            date = new Date(`${normalized}T00:00:00`);
        }
        // 沒有秒 "2025-10-29 14:35"
        else if (/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/.test(trimmed)) {
            date = new Date(trimmed.replace(' ', 'T') + ':00');
        }
        // 沒有秒 (斜線) "2025/10/29 14:35"
        else if (/^\d{4}\/\d{2}\/\d{2} \d{2}:\d{2}$/.test(trimmed)) {
            const normalized = trimmed.replace(/\//g,'-');
            date = new Date(normalized.replace(' ', 'T') + ':00');
        }
        // 緊湊格式 YYYYMMDDHHmmss 或 YYYYMMDDHHmm
        else if (/^\d{12,14}$/.test(trimmed)) {
            const y = trimmed.slice(0,4); const m = trimmed.slice(4,6); const d = trimmed.slice(6,8);
            const hh = trimmed.slice(8,10); const mi = trimmed.slice(10,12); const ss = trimmed.length === 14 ? trimmed.slice(12,14) : '00';
            date = new Date(`${y}-${m}-${d}T${hh}:${mi}:${ss}`);
        }
        // 最後嘗試原生 Date 解析
        else {
            const attempt = new Date(trimmed);
            if (!isNaN(attempt.getTime())) date = attempt;
        }
    }

    if (!date || isNaN(date.getTime())) return '-';

    const yyyy = date.getFullYear();
    const mm = String(date.getMonth() + 1).padStart(2, '0');
    const dd = String(date.getDate()).padStart(2, '0');
    const hh = String(date.getHours()).padStart(2, '0');
    const mi = String(date.getMinutes()).padStart(2, '0');
    const ss = String(date.getSeconds()).padStart(2, '0');

    return isBr ? `${yyyy}/${mm}/${dd}<br/>${hh}:${mi}:${ss}` : `${yyyy}/${mm}/${dd} ${hh}:${mi}:${ss}`;
}

// 格式化日期為 YYYY/MM/DD
export function formatDate(value, $separator = '/') {
    if (!value) return '';
    let date;
    if (value.toString().length === 8) {
        // 處理格式 YYYYMMDD
        const str = value.toString();
        const y = str.slice(0, 4);
        const m = str.slice(4, 6);
        const d = str.slice(6, 8);
        date = new Date(`${y}-${m}-${d}T00:00:00`);
    } else {
        date = new Date(value);
    }
    return date.toLocaleDateString('zh-TW', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    }).replace(/\//g, $separator);
}

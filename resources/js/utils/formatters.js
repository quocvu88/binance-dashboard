export const formatCurrency = (value, options = {}) => {
    if (value === null || value === undefined || isNaN(value)) return '$0.00';
    
    const absValue = Math.abs(value);
    const formatted = absValue.toLocaleString(undefined, {
        minimumFractionDigits: options.minDecimals ?? 2,
        maximumFractionDigits: options.maxDecimals ?? 2,
    });
    
    if (value < 0) {
        return `($${formatted})`;
    }
    return `$${formatted}`;
};

export const formatNumber = (value, options = {}) => {
    if (value === null || value === undefined || isNaN(value)) return '0';
    
    const absValue = Math.abs(value);
    const formatted = absValue.toLocaleString(undefined, {
        minimumFractionDigits: options.minDecimals ?? 0,
        maximumFractionDigits: options.maxDecimals ?? 4,
    });
    
    if (value < 0) {
        return `(${formatted})`;
    }
    return formatted;
};

export const getNumberColorClass = (value) => {
    if (value === null || value === undefined || isNaN(value)) return '';
    return value < 0 ? 'text-red-500' : '';
};

export const getPnLColorClass = (value) => {
    if (value === null || value === undefined || isNaN(value) || value === 0) return '';
    return value > 0 ? 'text-emerald-500' : 'text-red-500';
};

import { TextField } from '@mui/material';

export default function SearchInput({
    id,
    label,
    ariaLabel,
    placeholder,
    value,
    onChange,
    maxLength = 100,
    className = '',
}) {
    return (
        <TextField
            id={id}
            label={label}
            type="search"
            variant="outlined"
            size="small"
            fullWidth
            placeholder={placeholder}
            value={value}
            onChange={onChange}
            className={className}
            slotProps={{
                inputLabel: label ? { shrink: true } : undefined,
                htmlInput: {
                    maxLength,
                    ...(ariaLabel && !label ? { 'aria-label': ariaLabel } : {}),
                },
            }}
        />
    );
}

import { FormControl, InputLabel, MenuItem, Select } from '@mui/material';

export default function SelectInput({
    id,
    label,
    value,
    onChange,
    options,
    ariaLabel,
    className = '',
    name,
    required = false,
    disabled = false,
}) {
    const labelId = label ? `${id}-label` : undefined;

    return (
        <FormControl fullWidth size="small" className={className} disabled={disabled}>
            {label && (
                <InputLabel id={labelId} shrink>
                    {label}
                </InputLabel>
            )}
            <Select
                id={id}
                labelId={labelId}
                label={label}
                name={name}
                value={value === null || value === undefined ? '' : String(value)}
                onChange={onChange}
                displayEmpty
                required={required}
                inputProps={!label ? { 'aria-label': ariaLabel ?? id } : undefined}
                MenuProps={{ sx: { zIndex: 1600 } }}
            >
                {options.map((option) => (
                    <MenuItem
                        key={String(option.value)}
                        value={String(option.value)}
                        disabled={option.disabled ?? false}
                    >
                        {option.label}
                    </MenuItem>
                ))}
            </Select>
        </FormControl>
    );
}

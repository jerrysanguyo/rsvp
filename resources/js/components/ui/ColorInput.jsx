import React from 'react';

const HEX_COLOR = /^#[0-9A-Fa-f]{6}$/;

export default function ColorInput({ id, name, label, value, error, hint, onChange, disabled = false }) {
    const pickerValue = HEX_COLOR.test(value) ? value : '#D9C8F1';
    const descriptionId = error ? `${id}-error` : hint ? `${id}-hint` : undefined;

    const updateFromPicker = (event) => {
        onChange({ target: { name, value: event.target.value.toUpperCase() } });
    };

    return (
        <div className="ui-field">
            <label htmlFor={id}>{label}</label>
            <div className={`ui-color-input ${error ? 'ui-color-input--error' : ''}`}>
                <input
                    className="ui-color-input__picker"
                    type="color"
                    value={pickerValue}
                    aria-label={`Choose ${label.toLowerCase()}`}
                    onChange={updateFromPicker}
                    disabled={disabled}
                />
                <input
                    id={id}
                    name={name}
                    type="text"
                    value={value}
                    aria-invalid={Boolean(error)}
                    aria-describedby={descriptionId}
                    onChange={onChange}
                    placeholder="#D9C8F1"
                    pattern="^#[0-9A-Fa-f]{6}$"
                    maxLength={7}
                    disabled={disabled}
                    spellCheck={false}
                    autoComplete="off"
                />
            </div>
            {error && <p id={`${id}-error`} className="ui-field__error">{error}</p>}
            {!error && hint && <p id={`${id}-hint`} className="ui-field__hint">{hint}</p>}
        </div>
    );
}

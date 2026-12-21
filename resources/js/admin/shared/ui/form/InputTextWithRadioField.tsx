import type { ChangeEvent, ReactNode } from "react";
import { FieldLayout } from "./FieldLayout";
import { useFieldControl } from "./useFieldControl";
import type { FieldErrorValue } from "./validation";

type Props = {
    label?: string | null;
    name: string;
    value: string;
    onChange: (e: ChangeEvent<HTMLInputElement>) => void;
    radioName: string;
    radioId: string;
    radioChecked: boolean;
    onRadioChange: () => void;
    radioLabel?: string;
    isRequired?: boolean;
    placeholder?: string;
    isVertical?: boolean;
    error?: FieldErrorValue;
    children?: ReactNode;
};

export function InputTextWithRadioField({
    label = null,
    name,
    value,
    onChange,
    radioName,
    radioId,
    radioChecked,
    onRadioChange,
    radioLabel = "",
    isRequired,
    placeholder,
    isVertical = false,
    error,
    children,
}: Props) {
    const { controlProps, errorId } = useFieldControl({ error, isRequired });

    return (
        <FieldLayout
            layout={isVertical ? "vertical" : "horizontal"}
            label={label}
            htmlFor={controlProps.id}
            isRequired={isRequired}
            error={error}
            errorId={errorId}
            footer={children}
        >
            <div className="d-flex align-items-center">
                <div className="flex-grow-1 mr-3">
                    <input
                        {...controlProps}
                        type="text"
                        name={name}
                        placeholder={placeholder}
                        value={value}
                        onChange={onChange}
                    />
                </div>

                <div className="styled-radio mb-0 flex-shrink-0">
                    <input
                        type="radio"
                        className="input-is-correct"
                        id={radioId}
                        name={radioName}
                        checked={radioChecked}
                        onChange={onRadioChange}
                    />
                    <label htmlFor={radioId} className="mb-0">
                        {radioLabel}
                    </label>
                </div>
            </div>
        </FieldLayout>
    );
}

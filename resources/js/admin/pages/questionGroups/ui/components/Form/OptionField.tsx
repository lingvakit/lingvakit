import { ChangeEvent } from "react";
import { InputTextWithRadioField } from "@admin/shared/ui/form/InputTextWithRadioField";
import type { FieldErrorValue } from "@admin/shared/ui/form/validation";

type Props = {
    questionUuid: string;
    optionUuid: string;
    name?: string;
    label?: string | null;
    placeholder?: string;
    value: string;
    checked: boolean;
    error?: FieldErrorValue;
    onTextChange: (optionUuid: string, value: string) => void;
    onCheckedChange: (optionUuid: string) => void;
};

export function OptionField({
    questionUuid,
    optionUuid,
    name,
    label = null,
    placeholder = "Введите вариант ответа",
    value,
    checked,
    error,
    onTextChange,
    onCheckedChange,
}: Props) {
    const handleTextChange = (e: ChangeEvent<HTMLInputElement>): void => {
        onTextChange(optionUuid, e.target.value);
    };

    return (
        <InputTextWithRadioField
            name={name ?? `option_${optionUuid}`}
            placeholder={placeholder}
            value={value}
            onChange={handleTextChange}
            radioName={`correct_${questionUuid}`}
            radioId={`correct_${optionUuid}`}
            radioChecked={checked}
            onRadioChange={() => onCheckedChange(optionUuid)}
            isVertical={true}
            error={error}
        />
    );
}

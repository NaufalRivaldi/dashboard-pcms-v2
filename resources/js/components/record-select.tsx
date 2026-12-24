import { Check, ChevronDown } from 'lucide-react';
import type { KeyboardEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import { Input } from '@/components/ui/input';
import { useAnchoredPopover } from '@/hooks/use-anchored-popover';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { RecordOption } from '@/types';

type Props = {
    id: string;
    value: number | null;
    onChange: (value: number) => void;
    options: RecordOption[];
    placeholder: string;
    'aria-invalid'?: boolean;
    'aria-describedby'?: string;
};

type Choice = { id: number; label: string };

/** Every typed word must be somewhere in the label, in any order. */
function search(choices: Choice[], text: string): Choice[] {
    const words = text.toLowerCase().split(/\s+/).filter(Boolean);

    return choices.filter(({ label }) =>
        words.every((word) => label.toLowerCase().includes(word)),
    );
}

/**
 * A text field that searches in a list of records. Offers active records; an inactive one is only
 * listed while it is the current value.
 */
export default function RecordSelect({
    id,
    value,
    onChange,
    options,
    placeholder,
    ...control
}: Props) {
    const { t } = useTranslation();
    const [isOpen, setIsOpen] = useState(false);
    const [typed, setTyped] = useState<string | null>(null);
    const [activeIndex, setActiveIndex] = useState(0);
    const inputRef = useRef<HTMLInputElement>(null);
    const listRef = useAnchoredPopover(inputRef, isOpen);

    const choices = options
        .filter((option) => option.is_active || option.id === value)
        .map((option) => ({
            id: option.id,
            label: option.is_active
                ? option.name
                : t(':name (inactive)', { name: option.name }),
        }));
    const selected = choices.find((choice) => choice.id === value);
    const found = search(choices, typed ?? '');
    const active = isOpen ? found[activeIndex] : undefined;
    const listId = `${id}-list`;
    const optionId = (choice: Choice) => `${id}-option-${choice.id}`;
    const activeOptionId = active && optionId(active);

    useEffect(() => {
        if (activeOptionId) {
            document
                .getElementById(activeOptionId)
                ?.scrollIntoView({ block: 'nearest' });
        }
    }, [activeOptionId]);

    const open = () => {
        setActiveIndex(
            Math.max(
                choices.findIndex((choice) => choice.id === value),
                0,
            ),
        );
        setIsOpen(true);
    };

    const close = () => {
        setIsOpen(false);
        setTyped(null);
    };

    const choose = (choice: Choice) => {
        onChange(choice.id);
        close();
    };

    const type = (text: string) => {
        setTyped(text);
        setActiveIndex(0);
        setIsOpen(true);
    };

    const handleKeyDown = (event: KeyboardEvent) => {
        if (event.nativeEvent.isComposing) {
            return;
        }

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();

            if (!isOpen) {
                open();

                return;
            }

            const step = event.key === 'ArrowDown' ? 1 : -1;
            setActiveIndex(
                Math.max(0, Math.min(activeIndex + step, found.length - 1)),
            );
        } else if (event.key === 'Enter' && isOpen) {
            event.preventDefault();

            if (active) {
                choose(active);
            }
        } else if (event.key === 'Escape' && isOpen) {
            close();
        }
    };

    return (
        <div className="relative w-full">
            <Input
                {...control}
                ref={inputRef}
                id={id}
                role="combobox"
                aria-expanded={isOpen}
                aria-controls={isOpen ? listId : undefined}
                aria-autocomplete="list"
                aria-activedescendant={activeOptionId}
                autoComplete="off"
                spellCheck={false}
                className="truncate pr-9"
                placeholder={selected?.label ?? placeholder}
                value={typed ?? selected?.label ?? ''}
                onChange={(event) => type(event.target.value)}
                onClick={(event) => {
                    if (!isOpen) {
                        event.currentTarget.select();
                        open();
                    }
                }}
                onKeyDown={handleKeyDown}
                onBlur={close}
            />
            <ChevronDown className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 opacity-50" />

            {isOpen && (
                <div
                    ref={listRef}
                    popover="manual"
                    className="overflow-y-auto rounded-md border bg-popover p-1 text-sm text-popover-foreground shadow-md"
                    // Keeps the focus in the text field, so that the list stays open.
                    onMouseDown={(event) => event.preventDefault()}
                >
                    <div id={listId} role="listbox" aria-label={placeholder}>
                        {found.map((choice, index) => (
                            <div
                                key={choice.id}
                                id={optionId(choice)}
                                role="option"
                                tabIndex={-1}
                                aria-selected={choice.id === value}
                                className={cn(
                                    'relative cursor-default rounded-sm py-1.5 pr-8 pl-2 wrap-anywhere select-none',
                                    index === activeIndex &&
                                        'bg-accent text-accent-foreground',
                                )}
                                onMouseMove={() => setActiveIndex(index)}
                                onClick={() => choose(choice)}
                            >
                                {choice.label}
                                {choice.id === value && (
                                    <Check className="absolute top-2 right-2 size-4 text-muted-foreground" />
                                )}
                            </div>
                        ))}
                    </div>
                    {found.length === 0 && (
                        <p
                            role="status"
                            className="px-2 py-1.5 text-muted-foreground"
                        >
                            {t('Nothing found.')}
                        </p>
                    )}
                </div>
            )}
        </div>
    );
}

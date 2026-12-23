import { router } from '@inertiajs/react';
import { Check, Copy } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import FormField from '@/components/form-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useClipboard } from '@/hooks/use-clipboard';
import { useTranslation } from '@/hooks/use-translation';
import type { TemporaryPassword } from '@/types';

/** Shows a new temporary password once. It arrives as flash data, which the browser history does not keep. */
export default function TemporaryPasswordDialog() {
    const { t } = useTranslation();
    const [credentials, setCredentials] = useState<TemporaryPassword | null>(
        null,
    );
    const [copiedText, copy] = useClipboard();
    const passwordRef = useRef<HTMLInputElement>(null);

    useEffect(() => {
        return router.on('flash', (event) => {
            const flash = (event as CustomEvent).detail?.flash;
            const data = flash?.temporaryPassword as
                | TemporaryPassword
                | undefined;

            if (data) {
                setCredentials(data);
            }
        });
    }, []);

    if (!credentials) {
        return null;
    }

    const isCopied = copiedText === credentials.password;

    const handleCopy = async () => {
        // Browsers only allow copying on secure sites. Selecting the text lets the user copy it by hand.
        if (!(await copy(credentials.password))) {
            passwordRef.current?.focus();
            passwordRef.current?.select();
        }
    };

    return (
        <Dialog open onOpenChange={(isOpen) => !isOpen && setCredentials(null)}>
            <DialogContent
                onEscapeKeyDown={(event) => event.preventDefault()}
                onInteractOutside={(event) => event.preventDefault()}
            >
                <DialogHeader>
                    <DialogTitle>{t('Temporary password')}</DialogTitle>
                    <DialogDescription>
                        {t(
                            'This password is shown only once. The user must choose their own password after signing in.',
                        )}
                    </DialogDescription>
                </DialogHeader>

                <FormField id="temporary_username" label={t('Username')}>
                    {(control) => (
                        <Input
                            {...control}
                            value={credentials.username}
                            className="font-mono"
                            readOnly
                        />
                    )}
                </FormField>

                <FormField id="temporary_password" label={t('Password')}>
                    {(control) => (
                        <div className="flex gap-2">
                            <Input
                                {...control}
                                ref={passwordRef}
                                value={credentials.password}
                                className="font-mono"
                                autoComplete="off"
                                readOnly
                            />
                            <Button
                                type="button"
                                variant="secondary"
                                onClick={handleCopy}
                            >
                                {isCopied ? <Check /> : <Copy />}
                                <span aria-live="polite">
                                    {isCopied ? t('Copied') : t('Copy')}
                                </span>
                            </Button>
                        </div>
                    )}
                </FormField>

                <DialogFooter>
                    <DialogClose asChild>
                        <Button type="button">{t('Done')}</Button>
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

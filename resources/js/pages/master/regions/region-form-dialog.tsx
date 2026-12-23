import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import { store, update } from '@/routes/regions';
import type { Region } from '@/types';

type Props = {
    region: Region | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

function RegionForm({
    region,
    onSaved,
}: {
    region: Region | null;
    onSaved: () => void;
}) {
    const { t } = useTranslation();
    const { data, setData, submit, processing, errors } = useForm({
        code: region?.code ?? '',
        name: region?.name ?? '',
        is_active: region?.is_active ?? true,
    });

    const handleSubmit = (event: FormEvent) => {
        event.preventDefault();

        submit(region ? update(region.id) : store(), {
            preserveScroll: true,
            onSuccess: onSaved,
        });
    };

    return (
        <form onSubmit={handleSubmit} className="grid gap-6">
            <div className="grid gap-2">
                <Label htmlFor="code">{t('Code')}</Label>
                <Input
                    id="code"
                    value={data.code}
                    onChange={(event) => setData('code', event.target.value)}
                    className="uppercase"
                    maxLength={20}
                    autoComplete="off"
                    aria-invalid={Boolean(errors.code)}
                    required
                />
                <InputError message={errors.code} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="name">{t('Name')}</Label>
                <Input
                    id="name"
                    value={data.name}
                    onChange={(event) => setData('name', event.target.value)}
                    maxLength={255}
                    autoComplete="off"
                    aria-invalid={Boolean(errors.name)}
                    required
                />
                <InputError message={errors.name} />
            </div>

            <div className="grid gap-2">
                <div className="flex items-center gap-3">
                    <Checkbox
                        id="is_active"
                        checked={data.is_active}
                        onCheckedChange={(checked) =>
                            setData('is_active', checked === true)
                        }
                    />
                    <Label htmlFor="is_active">{t('Active')}</Label>
                </div>
                <InputError message={errors.is_active} />
            </div>

            <DialogFooter>
                <DialogClose asChild>
                    <Button type="button" variant="secondary">
                        {t('Cancel')}
                    </Button>
                </DialogClose>
                <Button type="submit" disabled={processing}>
                    {processing && <Spinner />}
                    {t('Save')}
                </Button>
            </DialogFooter>
        </form>
    );
}

export default function RegionFormDialog({
    region,
    open,
    onOpenChange,
}: Props) {
    const { t } = useTranslation();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {region ? t('Edit region') : t('New region')}
                    </DialogTitle>
                    <DialogDescription>
                        {t('Regions group branches in reports and analysis.')}
                    </DialogDescription>
                </DialogHeader>
                <RegionForm
                    region={region}
                    onSaved={() => onOpenChange(false)}
                />
            </DialogContent>
        </Dialog>
    );
}

import { translatable } from '@/lib/i18n';
import type { TableFilter } from '@/types';

export const statusFilter: TableFilter = {
    key: 'is_active',
    label: translatable('Status'),
    options: [
        { value: '1', label: translatable('Active') },
        { value: '0', label: translatable('Inactive') },
    ],
};

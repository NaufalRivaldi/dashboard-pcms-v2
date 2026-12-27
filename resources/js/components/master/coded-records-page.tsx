import { Head } from '@inertiajs/react';
import CreateButton from '@/components/create-button';
import DataTable from '@/components/data-table/data-table';
import DeleteRecordDialog from '@/components/delete-record-dialog';
import Heading from '@/components/heading';
import CodedRecordFormDialog from '@/components/master/coded-record-form-dialog';
import type { SaveRoutes } from '@/components/master/coded-record-form-dialog';
import RowActions from '@/components/row-actions';
import StatusSwitch from '@/components/status-switch';
import { useRecordDialogs } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import { statusFilter } from '@/lib/table-filters';
import type { CodedRecord, Column, Paginated, TableState } from '@/types';
import type { RouteDefinition } from '@/wayfinder';

type Props = {
    rows: Paginated<CodedRecord>;
    table: TableState;
    /** English keys marked with translatable(). */
    texts: {
        title: string;
        description: string;
        create: string;
        edit: string;
        remove: string;
        hint: string;
        empty: string;
    };
    routes: SaveRoutes & {
        destroy: (id: number) => RouteDefinition<'delete'>;
        status: (id: number) => RouteDefinition<'put'>;
    };
};

/** The whole screen for master data that has only a code, a name and a status. */
export default function CodedRecordsPage({
    rows,
    table,
    texts,
    routes,
}: Props) {
    const { t } = useTranslation();
    const { selected, form, confirm, openForm, openConfirm } =
        useRecordDialogs<CodedRecord>();

    const columns: Column<CodedRecord>[] = [
        {
            key: 'code',
            header: translatable('Code'),
            sortable: true,
            className: 'sm:w-32',
            cell: (record) => record.code,
        },
        {
            key: 'name',
            header: translatable('Name'),
            sortable: true,
            cell: (record) => record.name,
        },
        {
            key: 'is_active',
            header: translatable('Status'),
            sortable: true,
            className: 'sm:w-32',
            cell: (record) => (
                <StatusSwitch
                    record={record}
                    route={routes.status(record.id)}
                />
            ),
        },
        {
            key: 'actions',
            header: translatable('Actions'),
            className: 'text-right sm:w-24',
            cell: (record) => (
                <RowActions
                    name={record.name}
                    onEdit={() => openForm(record)}
                    onDelete={() => openConfirm(record)}
                />
            ),
        },
    ];

    return (
        <>
            <Head title={t(texts.title)} />

            <div className="px-4 py-6">
                <Heading
                    title={t(texts.title)}
                    description={t(texts.description)}
                />

                <DataTable
                    rows={rows}
                    state={table}
                    columns={columns}
                    filters={[statusFilter]}
                    searchPlaceholder={translatable('Search code or name...')}
                    emptyMessage={texts.empty}
                    actions={
                        <CreateButton
                            label={t(texts.create)}
                            onClick={() => openForm(null)}
                        />
                    }
                />
            </div>

            <CodedRecordFormDialog
                {...form}
                record={selected}
                title={t(selected ? texts.edit : texts.create)}
                description={t(texts.hint)}
                routes={routes}
            />

            {selected && (
                <DeleteRecordDialog
                    {...confirm}
                    title={t(texts.remove)}
                    name={selected.name}
                    route={routes.destroy(selected.id)}
                />
            )}
        </>
    );
}

import { Head } from '@inertiajs/react';
import CreateButton from '@/components/create-button';
import DataTable from '@/components/data-table/data-table';
import DeleteRecordDialog from '@/components/delete-record-dialog';
import Heading from '@/components/heading';
import RowActions from '@/components/row-actions';
import StatusSwitch from '@/components/status-switch';
import { useRecordDialogs } from '@/hooks/use-record-dialogs';
import { useTranslation } from '@/hooks/use-translation';
import { translatable } from '@/lib/i18n';
import { statusFilter } from '@/lib/table-filters';
import SubjectFormDialog from '@/pages/master/subjects/subject-form-dialog';
import { destroy, index, status } from '@/routes/subjects';
import type { Subject, Column, Paginated, TableState } from '@/types';

type Props = {
    subjects: Paginated<Subject>;
    table: TableState;
};

export default function SubjectsIndex({ subjects, table }: Props) {
    const { t } = useTranslation();
    const { selected, form, confirm, openForm, openConfirm } =
        useRecordDialogs<Subject>();

    const columns: Column<Subject>[] = [
        {
            key: 'name',
            header: translatable('Name'),
            sortable: true,
            cell: (subject) => subject.name,
        },
        {
            key: 'aliases',
            header: translatable('Other spellings'),
            className: 'whitespace-normal',
            cell: (subject) => subject.aliases.join(', ') || '-',
        },
        {
            key: 'is_active',
            header: translatable('Status'),
            sortable: true,
            cell: (subject) => (
                <StatusSwitch record={subject} route={status(subject.id)} />
            ),
        },
        {
            key: 'actions',
            header: translatable('Actions'),
            className: 'text-right',
            cell: (subject) => (
                <RowActions
                    name={subject.name}
                    onEdit={() => openForm(subject)}
                    onDelete={() => openConfirm(subject)}
                />
            ),
        },
    ];

    return (
        <>
            <Head title={t('Subjects')} />

            <div className="px-4 py-6">
                <Heading
                    title={t('Subjects')}
                    description={t(
                        'Manage the subjects and how files spell them',
                    )}
                />

                <DataTable
                    rows={subjects}
                    state={table}
                    columns={columns}
                    filters={[statusFilter]}
                    searchPlaceholder={translatable(
                        'Search name or spelling...',
                    )}
                    emptyMessage={translatable('No subjects found.')}
                    actions={
                        <CreateButton
                            label={t('New subject')}
                            onClick={() => openForm(null)}
                        />
                    }
                />
            </div>

            <SubjectFormDialog {...form} subject={selected} />

            {selected && (
                <DeleteRecordDialog
                    {...confirm}
                    title={t('Delete subject')}
                    name={selected.name}
                    route={destroy(selected.id)}
                />
            )}
        </>
    );
}

SubjectsIndex.layout = {
    breadcrumbs: [
        {
            title: translatable('Subjects'),
            href: index(),
        },
    ],
};

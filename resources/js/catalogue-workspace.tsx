import { useEffect, useState, type FormEvent } from 'react';
import { Button } from 'primereact/button';
import { Column } from 'primereact/column';
import { DataTable } from 'primereact/datatable';
import '../css/catalogue-workspace.css';

type Field = {
    key: string;
    label: string;
    type: 'text' | 'textarea' | 'date' | 'checkbox' | 'select' | 'json' | 'file';
    options?: string[];
    required?: boolean;
};
type Module = { key: string; title: string; fields: Field[]; columns: string[]; create: boolean; update: boolean };
type RecordRow = Record<string, unknown> & { id?: number; variant_id?: number };
type Page = { data: RecordRow[]; current_page: number; last_page: number; total: number };
type Props = { endpoint: string; csrf: string };

const display = (value: unknown): string => {
    if (value === null || value === undefined) return '';
    if (typeof value === 'object') return JSON.stringify(value);
    return String(value);
};

export function CatalogueWorkspace({ endpoint, csrf }: Props) {
    const [modules, setModules] = useState<Module[]>([]);
    const [active, setActive] = useState('');
    const [records, setRecords] = useState<Page>();
    const [page, setPage] = useState(1);
    const [version, setVersion] = useState(0);
    const [editing, setEditing] = useState<RecordRow | null>();
    const [result, setResult] = useState<unknown>();
    const [error, setError] = useState('');
    const [saving, setSaving] = useState(false);
    const selected = modules.find((module) => module.key === active);

    useEffect(() => {
        const abort = new AbortController();
        fetch(endpoint, { headers: { Accept: 'application/json' }, signal: abort.signal })
            .then(async (response) => {
                if (!response.ok) throw new Error('Catalogue workspace access is unavailable.');
                const items: Module[] = await response.json();
                setModules(items);
                setActive(items[0]?.key ?? '');
            })
            .catch((reason: Error) => { if (!abort.signal.aborted) setError(reason.message); });
        return () => abort.abort();
    }, [endpoint]);

    useEffect(() => {
        if (!active) return;
        const abort = new AbortController();
        fetch(`${endpoint}/${active}?page=${page}`, { headers: { Accept: 'application/json' }, signal: abort.signal })
            .then(async (response) => {
                if (!response.ok) throw new Error('Could not read this module.');
                setRecords(await response.json());
            })
            .catch((reason: Error) => { if (!abort.signal.aborted) setError(reason.message); });
        return () => abort.abort();
    }, [endpoint, active, page, version]);

    async function save(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!selected || saving) return;
        const fields = new FormData(event.currentTarget);
        const payload: Record<string, unknown> = {};
        const hasFile = selected.fields.some(({ type }) => type === 'file');
        setError('');
        setResult(undefined);
        setSaving(true);
        try {
            for (const field of selected.fields) {
                const raw = fields.get(field.key);
                if (field.type === 'checkbox') {
                    payload[field.key] = raw === '1';
                    fields.set(field.key, raw === '1' ? '1' : '0');
                } else if (field.type === 'json') {
                    payload[field.key] = raw ? JSON.parse(String(raw)) : null;
                } else if (field.type === 'date' && raw) {
                    payload[field.key] = new Date(String(raw)).toISOString();
                    fields.set(field.key, String(payload[field.key]));
                } else {
                    payload[field.key] = raw === '' ? null : raw;
                }
            }
            payload.reason = fields.get('reason');
            if (editing && hasFile) fields.set('_method', 'PATCH');
            const response = await fetch(`${endpoint}/${selected.key}${editing ? '/' + editing.id : ''}`, {
                method: editing && !hasFile ? 'PATCH' : 'POST',
                headers: {
                    Accept: 'application/json', 'X-CSRF-TOKEN': csrf,
                    ...(!hasFile && { 'Content-Type': 'application/json' }),
                },
                body: hasFile ? fields : JSON.stringify(payload),
            });
            const output = await response.json();
            if (!response.ok) throw new Error(Object.values(output.errors ?? {}).flat().join(' ') || output.message || 'Unable to save this record.');
            setResult(output.data ?? output);
            setEditing(undefined);
            setVersion((previous) => previous + 1);
        } catch (reason) {
            setError(reason instanceof Error ? reason.message : 'Unable to save this record.');
        } finally {
            setSaving(false);
        }
    }

    return <section className="catalogue-workspace">
        <h1>Catalogue workspace</h1>
        <div className="catalogue-workspace-grid">
            <nav aria-label="Catalogue modules">
                {modules.map((module) => <button key={module.key} type="button"
                    aria-current={active === module.key ? 'page' : undefined}
                    onClick={() => {
                        if (active === module.key) return;
                        setActive(module.key);
                        setPage(1);
                        setRecords(undefined);
                        setEditing(undefined);
                        setResult(undefined);
                        setError('');
                    }}>
                    {module.title}
                </button>)}
            </nav>
            <section aria-labelledby="catalogue-module-name">
                {error && <p role="alert">{error}</p>}
                {selected && <>
                    <h2 id="catalogue-module-name">{selected.title}</h2>
                    {selected.create && <Button type="button" label={selected.key === 'price-preview' ? 'Calculate price' : 'New record'} onClick={() => { setEditing(null); setResult(undefined); }} />}
                    {editing !== undefined && <form key={selected.key + (editing?.id ?? 'new')} onSubmit={save}>
                        {selected.fields.map((field) => {
                            const value = display(editing?.[field.key]);
                            const fieldId = `catalogue-${selected.key}-${field.key}`;
                            return <div key={field.key} className="catalogue-workspace-field">
                                <label htmlFor={fieldId}>{field.label}</label>
                                {field.type === 'select'
                                    ? <select id={fieldId} name={field.key} defaultValue={value} required={field.required}><option value="">Select</option>{field.options?.map((option) => <option key={option}>{option}</option>)}</select>
                                    : field.type === 'textarea' || field.type === 'json'
                                        ? <textarea id={fieldId} name={field.key} defaultValue={value} required={field.required} />
                                        : field.type === 'checkbox'
                                            ? <input id={fieldId} name={field.key} type="checkbox" value="1" defaultChecked={value === 'true' || value === '1'} />
                                            : <input id={fieldId} name={field.key} type={field.type === 'date' ? 'datetime-local' : field.type} defaultValue={field.type === 'file' ? undefined : field.type === 'date' ? value.slice(0, 16) : value}
                                                required={field.required && !(editing && field.type === 'file')} />}
                            </div>;
                        })}
                        {selected.key !== 'price-preview' && <div className="catalogue-workspace-field">
                            <label htmlFor={`catalogue-${selected.key}-reason`}>Reason</label>
                            <input id={`catalogue-${selected.key}-reason`} name="reason" required maxLength={255} />
                        </div>}
                        <div className="catalogue-workspace-actions">
                            <Button type="submit" label={selected.key === 'price-preview' ? 'Run calculation' : 'Save'} disabled={saving} />
                            <Button type="button" label="Cancel" disabled={saving} onClick={() => setEditing(undefined)} />
                        </div>
                    </form>}
                    {result !== undefined && <div className="catalogue-workspace-result" role="status">
                        {selected.key === 'price-preview' ? <pre>{JSON.stringify(result, null, 2)}</pre> : 'Saved.'}
                    </div>}
                    {selected.columns.length > 0 && <div className="catalogue-workspace-table">
                        <DataTable value={records?.data ?? []} dataKey={selected.key === 'inventory' ? 'variant_id' : 'id'} emptyMessage={records ? 'No records' : 'Loading…'}>
                            {selected.columns.map((column) => <Column key={column} field={column} header={column.replaceAll('_', ' ')}
                                body={(row: RecordRow) => display(row[column])} />)}
                            {selected.update && <Column header="Actions" body={(row: RecordRow) => <Button type="button" label="Edit" onClick={() => { setEditing(row); setResult(undefined); }} />} />}
                        </DataTable>
                    </div>}
                    {records && records.last_page > 1 && <div className="catalogue-workspace-actions">
                        <Button type="button" label="Previous" disabled={page <= 1} onClick={() => setPage(page - 1)} />
                        <span>Page {page} of {records.last_page}</span>
                        <Button type="button" label="Next" disabled={page >= records.last_page} onClick={() => setPage(page + 1)} />
                    </div>}
                </>}
            </section>
        </div>
    </section>;
}

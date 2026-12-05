import { createRoot } from 'react-dom/client';
import { PrimeReactProvider } from 'primereact/api';
import { Card } from 'primereact/card';
import { CatalogueWorkspace } from './catalogue-workspace';

const root = document.getElementById('admin-app');

if (root) {
    createRoot(root).render(
        <PrimeReactProvider value={{ unstyled: true }}>
            <Card
                title={<h2 className="text-lg font-semibold">Administration</h2>}
                className="panel"
            >
                <p className="mt-2 text-stone-600">Your staff session passed role and two-factor checks.</p>
            </Card>
        </PrimeReactProvider>,
    );
}

const workspace = document.getElementById('catalogue-workspace');
if (workspace?.dataset.endpoint && workspace.dataset.csrf) {
    createRoot(workspace).render(
        <PrimeReactProvider value={{ unstyled: true }}>
            <CatalogueWorkspace endpoint={workspace.dataset.endpoint} csrf={workspace.dataset.csrf} />
        </PrimeReactProvider>,
    );
}

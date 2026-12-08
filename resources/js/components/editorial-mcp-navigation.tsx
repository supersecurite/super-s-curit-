import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

type Props = { current: 'connectors' | 'proposals' | 'tools' };

const items = [
    { key: 'connectors', label: 'Connecteurs', href: '/editorial-mcp' },
    { key: 'proposals', label: 'Propositions', href: '/editorial-mcp/proposals' },
    { key: 'tools', label: 'Outils', href: '/editorial-mcp/tools' },
] as const;

export function EditorialMcpNavigation({ current }: Props) {
    return <nav aria-label="Navigation MCP editorial" className="flex flex-wrap gap-2">
        {items.map((item) => <Button key={item.key} asChild variant={current === item.key ? 'default' : 'outline'}>
            <Link href={item.href} aria-current={current === item.key ? 'page' : undefined}>{item.label}</Link>
        </Button>)}
    </nav>;
}

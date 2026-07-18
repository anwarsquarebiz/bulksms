import { Head, Link, router } from '@inertiajs/react';
import {
    ChevronLeft,
    CheckCircle2,
    XCircle,
    Clock,
    Calendar,
    RefreshCw,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import campaigns from '@/routes/campaigns';
import type { BreadcrumbItem } from '@/types';

type VoicemailDrop = {
    id: number;
    phone: string;
    status:
        | 'pending'
        | 'dialing'
        | 'ringing'
        | 'dropping'
        | 'dropped'
        | 'done'
        | 'failed';
    note: string | null;
    audio_played: boolean;
    updated_at: string;
};

type Campaign = {
    id: number;
    name: string;
    channel: 'sms' | 'voicemail' | 'both';
    message: string;
    status: 'draft' | 'scheduled' | 'sending' | 'completed' | 'failed';
    total_recipients: number;
    sent_count: number;
    delivered_count: number;
    failed_count: number;
    voicemail_dropped_count?: number;
    voicemail_failed_count?: number;
    caller_id?: string | null;
    telnyx_connection_id?: string | null;
    audio_url?: string | null;
    scheduled_at: string | null;
    started_at: string | null;
    completed_at: string | null;
    provider?: {
        id: number;
        display_name: string;
    };
    groups: Array<{
        id: number;
        name: string;
    }>;
    messages?: Array<{
        id: number;
        to: string;
        status: string;
        sent_at: string | null;
    }>;
    voicemail_drops?: VoicemailDrop[];
};

type Props = {
    campaign: Campaign;
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Campaigns',
        href: campaigns.index().url,
    },
    {
        title: 'Campaign Details',
        href: '#',
    },
];

const statusConfig = {
    draft: { label: 'Draft', variant: 'secondary' as const, icon: Clock },
    scheduled: {
        label: 'Scheduled',
        variant: 'default' as const,
        icon: Calendar,
    },
    sending: { label: 'Sending', variant: 'default' as const, icon: Clock },
    completed: {
        label: 'Completed',
        variant: 'default' as const,
        icon: CheckCircle2,
    },
    failed: {
        label: 'Failed',
        variant: 'destructive' as const,
        icon: XCircle,
    },
};

const channelLabels: Record<Campaign['channel'], string> = {
    sms: 'SMS',
    voicemail: 'Voicemail',
    both: 'SMS + Voicemail',
};

const dropStatusVariant: Record<
    VoicemailDrop['status'],
    'secondary' | 'default' | 'destructive' | 'outline'
> = {
    pending: 'secondary',
    dialing: 'outline',
    ringing: 'outline',
    dropping: 'default',
    dropped: 'default',
    done: 'secondary',
    failed: 'destructive',
};

export default function CampaignsShow({ campaign }: Props) {
    const StatusIcon = statusConfig[campaign.status].icon;
    const includesVm =
        campaign.channel === 'voicemail' || campaign.channel === 'both';
    const includesSms =
        campaign.channel === 'sms' || campaign.channel === 'both';
    const deliveryRate =
        campaign.sent_count > 0
            ? Math.round(
                  (campaign.delivered_count / campaign.sent_count) * 100,
              )
            : 0;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={campaign.name} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex items-center justify-between gap-2">
                    <Button asChild variant="ghost" size="sm" className="-ml-2">
                        <Link href={campaigns.index()}>
                            <ChevronLeft className="mr-1 size-4" />
                            Back
                        </Link>
                    </Button>
                    {campaign.status === 'sending' && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                router.reload({ only: ['campaign'] })
                            }
                        >
                            <RefreshCw className="mr-2 size-3.5" />
                            Refresh
                        </Button>
                    )}
                </div>

                <div className="space-y-6">
                    <Card>
                        <CardHeader>
                            <div className="flex items-start justify-between">
                                <div className="space-y-1">
                                    <CardTitle className="flex flex-wrap items-center gap-2">
                                        {campaign.name}
                                        <Badge variant="outline">
                                            {channelLabels[campaign.channel]}
                                        </Badge>
                                        <Badge
                                            variant={
                                                statusConfig[campaign.status]
                                                    .variant
                                            }
                                        >
                                            <StatusIcon className="mr-1 size-3" />
                                            {
                                                statusConfig[campaign.status]
                                                    .label
                                            }
                                        </Badge>
                                    </CardTitle>
                                    {includesSms && campaign.message && (
                                        <p className="text-sm text-muted-foreground">
                                            {campaign.message}
                                        </p>
                                    )}
                                    {includesVm && campaign.audio_url && (
                                        <p className="text-sm text-muted-foreground">
                                            Audio:{' '}
                                            <a
                                                href={campaign.audio_url}
                                                className="underline"
                                                target="_blank"
                                                rel="noreferrer"
                                            >
                                                voicemail file
                                            </a>
                                        </p>
                                    )}
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div className="grid gap-4 md:grid-cols-4">
                                <div>
                                    <p className="text-xs text-muted-foreground">
                                        Total Recipients
                                    </p>
                                    <p className="text-2xl font-semibold">
                                        {campaign.total_recipients}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">
                                        {includesVm && !includesSms
                                            ? 'Dropped'
                                            : 'Sent'}
                                    </p>
                                    <p className="text-2xl font-semibold">
                                        {includesVm && !includesSms
                                            ? (campaign.voicemail_dropped_count ??
                                              0)
                                            : campaign.sent_count}
                                    </p>
                                </div>
                                {includesSms && (
                                    <div>
                                        <p className="text-xs text-muted-foreground">
                                            Delivered
                                        </p>
                                        <p className="text-2xl font-semibold">
                                            {campaign.delivered_count} (
                                            {deliveryRate}%)
                                        </p>
                                    </div>
                                )}
                                {includesVm && includesSms && (
                                    <div>
                                        <p className="text-xs text-muted-foreground">
                                            VM Dropped
                                        </p>
                                        <p className="text-2xl font-semibold">
                                            {campaign.voicemail_dropped_count ??
                                                0}
                                        </p>
                                    </div>
                                )}
                                <div>
                                    <p className="text-xs text-muted-foreground">
                                        Failed
                                    </p>
                                    <p className="text-2xl font-semibold text-destructive">
                                        {includesVm && !includesSms
                                            ? (campaign.voicemail_failed_count ??
                                              campaign.failed_count)
                                            : campaign.failed_count}
                                    </p>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <div className="grid gap-4 md:grid-cols-2">
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-sm">
                                    Campaign Details
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2 text-sm">
                                {campaign.provider && (
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">
                                            Provider:
                                        </span>
                                        <span>
                                            {campaign.provider.display_name}
                                        </span>
                                    </div>
                                )}
                                {campaign.caller_id && (
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">
                                            Caller ID:
                                        </span>
                                        <span>{campaign.caller_id}</span>
                                    </div>
                                )}
                                {campaign.groups.length > 0 && (
                                    <div>
                                        <span className="text-muted-foreground">
                                            Groups:
                                        </span>
                                        <div className="mt-1 flex flex-wrap gap-1">
                                            {campaign.groups.map((group) => (
                                                <Badge
                                                    key={group.id}
                                                    variant="outline"
                                                >
                                                    {group.name}
                                                </Badge>
                                            ))}
                                        </div>
                                    </div>
                                )}
                                {campaign.scheduled_at && (
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">
                                            Scheduled:
                                        </span>
                                        <span>
                                            {new Date(
                                                campaign.scheduled_at,
                                            ).toLocaleString()}
                                        </span>
                                    </div>
                                )}
                                {campaign.started_at && (
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">
                                            Started:
                                        </span>
                                        <span>
                                            {new Date(
                                                campaign.started_at,
                                            ).toLocaleString()}
                                        </span>
                                    </div>
                                )}
                                {campaign.completed_at && (
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">
                                            Completed:
                                        </span>
                                        <span>
                                            {new Date(
                                                campaign.completed_at,
                                            ).toLocaleString()}
                                        </span>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    </div>

                    {includesVm && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-sm">
                                    Voicemail drops
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                {!campaign.voicemail_drops?.length ? (
                                    <p className="text-sm text-muted-foreground">
                                        No voicemail recipients yet.
                                    </p>
                                ) : (
                                    <div className="overflow-x-auto">
                                        <table className="w-full text-sm">
                                            <thead>
                                                <tr className="border-b text-left text-muted-foreground">
                                                    <th className="py-2 pr-4 font-medium">
                                                        Phone
                                                    </th>
                                                    <th className="py-2 pr-4 font-medium">
                                                        Status
                                                    </th>
                                                    <th className="py-2 font-medium">
                                                        Note
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {campaign.voicemail_drops.map(
                                                    (drop) => (
                                                        <tr
                                                            key={drop.id}
                                                            className="border-b last:border-0"
                                                        >
                                                            <td className="py-2 pr-4 font-mono text-xs">
                                                                {drop.phone}
                                                            </td>
                                                            <td className="py-2 pr-4">
                                                                <Badge
                                                                    variant={
                                                                        dropStatusVariant[
                                                                            drop
                                                                                .status
                                                                        ]
                                                                    }
                                                                >
                                                                    {
                                                                        drop.status
                                                                    }
                                                                </Badge>
                                                            </td>
                                                            <td className="py-2 text-muted-foreground">
                                                                {drop.note ||
                                                                    '—'}
                                                            </td>
                                                        </tr>
                                                    ),
                                                )}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    )}

                    {includesSms && !!campaign.messages?.length && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-sm">
                                    SMS messages
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="overflow-x-auto">
                                    <table className="w-full text-sm">
                                        <thead>
                                            <tr className="border-b text-left text-muted-foreground">
                                                <th className="py-2 pr-4 font-medium">
                                                    To
                                                </th>
                                                <th className="py-2 pr-4 font-medium">
                                                    Status
                                                </th>
                                                <th className="py-2 font-medium">
                                                    Sent at
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {campaign.messages.map((msg) => (
                                                <tr
                                                    key={msg.id}
                                                    className="border-b last:border-0"
                                                >
                                                    <td className="py-2 pr-4 font-mono text-xs">
                                                        {msg.to}
                                                    </td>
                                                    <td className="py-2 pr-4">
                                                        <Badge variant="outline">
                                                            {msg.status}
                                                        </Badge>
                                                    </td>
                                                    <td className="py-2 text-muted-foreground">
                                                        {msg.sent_at
                                                            ? new Date(
                                                                  msg.sent_at,
                                                              ).toLocaleString()
                                                            : '—'}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </CardContent>
                        </Card>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}

import { Head, Link, useForm } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import smsProviders from '@/routes/sms-providers';
import type { BreadcrumbItem } from '@/types';

type ProviderType = {
    value: string;
    label: string;
};

type Props = {
    providerTypes: ProviderType[];
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'SMS Providers',
        href: smsProviders.index().url,
    },
    {
        title: 'Add Provider',
        href: smsProviders.create().url,
    },
];

const defaultDisplayNames: Record<string, string> = {
    telnyx: 'Telnyx',
    twilio: 'Twilio',
    signalwire: 'SignalWire',
};

export default function SmsProvidersCreate({ providerTypes }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        name: providerTypes[0]?.value || '',
        display_name: providerTypes[0]
            ? defaultDisplayNames[providerTypes[0].value] || ''
            : '',
        is_active: true,
        is_default: false,
        priority: 0,
        credentials: {
            api_key: '',
            messaging_profile_id: '',
            from_number: '',
            connection_id: '',
            public_key: '',
            beep_webhook_secret: '',
            voicemail_queue: 'voicemail',
            use_amd: true,
            use_local_beep: false,
            account_sid: '',
            auth_token: '',
            project_id: '',
            api_token: '',
            space_url: '',
        },
    });

    const handleProviderTypeChange = (value: string) => {
        setData((current) => ({
            ...current,
            name: value,
            display_name: defaultDisplayNames[value] || current.display_name,
        }));
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post(smsProviders.store().url, {
            preserveScroll: true,
        });
    };

    const renderCredentialsFields = () => {
        switch (data.name) {
            case 'telnyx':
                return (
                    <>
                        <div className="space-y-2">
                            <Label htmlFor="api_key">
                                API Key <span className="text-destructive">*</span>
                            </Label>
                            <Input
                                id="api_key"
                                type="password"
                                value={data.credentials.api_key}
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        api_key: e.target.value,
                                    })
                                }
                                required
                                placeholder="TELNYX_API_KEY"
                            />
                            <InputError
                                message={
                                    errors['credentials.api_key'] as string
                                }
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="messaging_profile_id">
                                Messaging Profile ID
                            </Label>
                            <Input
                                id="messaging_profile_id"
                                value={data.credentials.messaging_profile_id}
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        messaging_profile_id: e.target.value,
                                    })
                                }
                                placeholder="Optional"
                            />
                            <InputError
                                message={
                                    errors[
                                        'credentials.messaging_profile_id'
                                    ] as string
                                }
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="from_number">From Number</Label>
                            <Input
                                id="from_number"
                                value={data.credentials.from_number}
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        from_number: e.target.value,
                                    })
                                }
                                placeholder="Optional - Default sender number"
                            />
                            <InputError
                                message={
                                    errors['credentials.from_number'] as string
                                }
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="connection_id">
                                Call Control Connection ID
                            </Label>
                            <Input
                                id="connection_id"
                                value={data.credentials.connection_id || ''}
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        connection_id: e.target.value,
                                    })
                                }
                                placeholder="Required for ringless voicemail"
                            />
                            <p className="text-xs text-muted-foreground">
                                Telnyx Call Control Application ID used for
                                voicemail drop campaigns.
                            </p>
                            <InputError
                                message={
                                    errors[
                                        'credentials.connection_id'
                                    ] as string
                                }
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="public_key">
                                Webhook Public Key (optional)
                            </Label>
                            <Input
                                id="public_key"
                                value={data.credentials.public_key || ''}
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        public_key: e.target.value,
                                    })
                                }
                                placeholder="Base64 Ed25519 public key"
                            />
                            <InputError
                                message={
                                    errors['credentials.public_key'] as string
                                }
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="voicemail_queue">
                                Voicemail Queue Name
                            </Label>
                            <Input
                                id="voicemail_queue"
                                value={
                                    data.credentials.voicemail_queue ||
                                    'voicemail'
                                }
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        voicemail_queue: e.target.value,
                                    })
                                }
                                placeholder="voicemail"
                            />
                            <InputError
                                message={
                                    errors[
                                        'credentials.voicemail_queue'
                                    ] as string
                                }
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="beep_webhook_secret">
                                Beep Webhook Secret (optional)
                            </Label>
                            <Input
                                id="beep_webhook_secret"
                                type="password"
                                value={
                                    data.credentials.beep_webhook_secret || ''
                                }
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        beep_webhook_secret: e.target.value,
                                    })
                                }
                                placeholder="For local beep sidecar"
                            />
                            <InputError
                                message={
                                    errors[
                                        'credentials.beep_webhook_secret'
                                    ] as string
                                }
                            />
                        </div>
                        <div className="flex flex-wrap gap-6">
                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={
                                        data.credentials.use_amd !== false
                                    }
                                    onChange={(e) =>
                                        setData('credentials', {
                                            ...data.credentials,
                                            use_amd: e.target.checked,
                                        })
                                    }
                                    className="rounded border-input"
                                />
                                Use Premium AMD
                            </label>
                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={!!data.credentials.use_local_beep}
                                    onChange={(e) =>
                                        setData('credentials', {
                                            ...data.credentials,
                                            use_local_beep: e.target.checked,
                                        })
                                    }
                                    className="rounded border-input"
                                />
                                Use local beep detection
                            </label>
                        </div>
                    </>
                );

            case 'twilio':
                return (
                    <>
                        <div className="space-y-2">
                            <Label htmlFor="account_sid">
                                Account SID <span className="text-destructive">*</span>
                            </Label>
                            <Input
                                id="account_sid"
                                value={data.credentials.account_sid}
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        account_sid: e.target.value,
                                    })
                                }
                                required
                                placeholder="ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
                            />
                            <InputError
                                message={
                                    errors['credentials.account_sid'] as string
                                }
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="auth_token">
                                Auth Token <span className="text-destructive">*</span>
                            </Label>
                            <Input
                                id="auth_token"
                                type="password"
                                value={data.credentials.auth_token}
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        auth_token: e.target.value,
                                    })
                                }
                                required
                                placeholder="Your Auth Token"
                            />
                            <InputError
                                message={
                                    errors['credentials.auth_token'] as string
                                }
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="from_number">From Number</Label>
                            <Input
                                id="from_number"
                                value={data.credentials.from_number}
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        from_number: e.target.value,
                                    })
                                }
                                placeholder="Optional - Default sender number"
                            />
                            <InputError
                                message={
                                    errors['credentials.from_number'] as string
                                }
                            />
                        </div>
                    </>
                );

            case 'signalwire':
                return (
                    <>
                        <div className="space-y-2">
                            <Label htmlFor="project_id">
                                Project ID <span className="text-destructive">*</span>
                            </Label>
                            <Input
                                id="project_id"
                                value={data.credentials.project_id}
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        project_id: e.target.value,
                                    })
                                }
                                required
                                placeholder="Your Project ID"
                            />
                            <InputError
                                message={
                                    errors['credentials.project_id'] as string
                                }
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="api_token">
                                API Token <span className="text-destructive">*</span>
                            </Label>
                            <Input
                                id="api_token"
                                type="password"
                                value={data.credentials.api_token}
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        api_token: e.target.value,
                                    })
                                }
                                required
                                placeholder="Your API Token"
                            />
                            <InputError
                                message={
                                    errors['credentials.api_token'] as string
                                }
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="space_url">
                                Space URL <span className="text-destructive">*</span>
                            </Label>
                            <Input
                                id="space_url"
                                value={data.credentials.space_url}
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        space_url: e.target.value,
                                    })
                                }
                                required
                                placeholder="your-space.signalwire.com"
                            />
                            <InputError
                                message={
                                    errors['credentials.space_url'] as string
                                }
                            />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="from_number">From Number</Label>
                            <Input
                                id="from_number"
                                value={data.credentials.from_number}
                                onChange={(e) =>
                                    setData('credentials', {
                                        ...data.credentials,
                                        from_number: e.target.value,
                                    })
                                }
                                placeholder="Optional - Default sender number"
                            />
                            <InputError
                                message={
                                    errors['credentials.from_number'] as string
                                }
                            />
                        </div>
                    </>
                );

            default:
                return null;
        }
    };

    if (providerTypes.length === 0) {
        return (
            <AppLayout breadcrumbs={breadcrumbs}>
                <Head title="Add SMS Provider" />

                <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                    <div className="flex items-center gap-2">
                        <Button asChild variant="ghost" size="sm" className="-ml-2">
                            <Link href={smsProviders.index()}>
                                <ChevronLeft className="mr-1 size-4" />
                                Back
                            </Link>
                        </Button>
                    </div>

                    <Heading
                        title="Add Provider"
                        description="All supported provider types are already configured."
                    />

                    <Card className="max-w-2xl">
                        <CardContent className="pt-6">
                            <p className="text-sm text-muted-foreground">
                                Telnyx, Twilio, and SignalWire providers already
                                exist. Edit an existing provider to update its
                                credentials.
                            </p>
                        </CardContent>
                    </Card>
                </div>
            </AppLayout>
        );
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Add SMS Provider" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex items-center gap-2">
                    <Button asChild variant="ghost" size="sm" className="-ml-2">
                        <Link href={smsProviders.index()}>
                            <ChevronLeft className="mr-1 size-4" />
                            Back
                        </Link>
                    </Button>
                </div>

                <Heading
                    title="Add Provider"
                    description="Add a new SMS service provider and configure its API credentials."
                />

                <Card className="max-w-2xl">
                    <CardContent className="pt-6">
                        <form onSubmit={handleSubmit} className="space-y-6">
                            <div className="space-y-2">
                                <Label htmlFor="name">
                                    Provider Type <span className="text-destructive">*</span>
                                </Label>
                                <Select
                                    value={data.name}
                                    onValueChange={handleProviderTypeChange}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Select a provider" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {providerTypes.map((type) => (
                                            <SelectItem
                                                key={type.value}
                                                value={type.value}
                                            >
                                                {type.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-4 md:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="display_name">
                                        Display Name
                                    </Label>
                                    <Input
                                        id="display_name"
                                        value={data.display_name}
                                        onChange={(e) =>
                                            setData('display_name', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.display_name} />
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="priority">Priority</Label>
                                    <Input
                                        id="priority"
                                        type="number"
                                        min="0"
                                        value={data.priority}
                                        onChange={(e) =>
                                            setData(
                                                'priority',
                                                parseInt(e.target.value) || 0,
                                            )
                                        }
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Higher priority = used first in failover
                                    </p>
                                    <InputError message={errors.priority as string} />
                                </div>
                            </div>

                            <div className="space-y-4">
                                <div className="flex items-center gap-4">
                                    <label className="flex items-center gap-2">
                                        <input
                                            type="checkbox"
                                            checked={data.is_active}
                                            onChange={(e) =>
                                                setData('is_active', e.target.checked)
                                            }
                                            className="rounded border-input"
                                        />
                                        <span>Active</span>
                                    </label>
                                    <InputError message={errors.is_active as string} />
                                </div>

                                <div className="flex items-center gap-4">
                                    <label className="flex items-center gap-2">
                                        <input
                                            type="checkbox"
                                            checked={data.is_default}
                                            onChange={(e) =>
                                                setData('is_default', e.target.checked)
                                            }
                                            className="rounded border-input"
                                        />
                                        <span>Set as Default Provider</span>
                                    </label>
                                    <InputError message={errors.is_default as string} />
                                </div>
                            </div>

                            <div className="space-y-4 border-t pt-6">
                                <h3 className="text-lg font-semibold">
                                    API Credentials
                                </h3>
                                {renderCredentialsFields()}
                            </div>

                            <div className="flex items-center justify-end gap-2 pt-2">
                                <Button type="submit" disabled={processing}>
                                    Add Provider
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}

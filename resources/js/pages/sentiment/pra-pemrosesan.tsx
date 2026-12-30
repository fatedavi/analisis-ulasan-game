import { Play, RefreshCw } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';

import { Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { nf } from '@/lib/format';
import sentiment from '@/routes/sentiment';
import { preprocess as apiPreprocess } from '@/routes/api';

type PreprocessStep = {
    key: string;
    label: string;
    deskripsi: string;
    output: string;
    token_count: number | null;
};

type PreprocessResponse = {
    text_input: string;
    text_final: string;
    steps: PreprocessStep[];
};

const EXAMPLES = [
    'Aku tidak mempermasalahkan gacha operator dan senjata. Tapi sistem esensi busuk. Sangat tidak imbang penggunaan sanity dengan drop yang diinginkan. Login esensi repeat.',
    'Game yang dinanti-nanti daridulu. Pokoknya mantap',
    'Force close tiap mau login, masa iya chipset dimensity 8500u gk kuat??',
];

export default function PraPemrosesan({
    text,
}: {
    text: string | null;
}) {
    const [inputText, setInputText] = useState(text ?? '');
    const [steps, setSteps] = useState<PreprocessStep[]>([]);
    const [textFinal, setTextFinal] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        if (text && inputText === '') {
            setInputText(text);
        }
    }, [text]);

    async function runPreprocess(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        setError(null);
        setSteps([]);
        setTextFinal('');

        if (inputText.trim().length === 0) {
            setError('Teks ulasan tidak boleh kosong.');
            return;
        }

        setBusy(true);

        try {
            const response = await fetch(apiPreprocess().url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify({ text: inputText }),
            });

            const body = (await response.json()) as
                | PreprocessResponse
                | { error?: string; message?: string };

            if (!response.ok) {
                setError(
                    (body as { error?: string; message?: string }).error ??
                        (body as { error?: string; message?: string }).message ??
                        'Pra-pemrosesan gagal.',
                );
                return;
            }

            const result = body as PreprocessResponse;
            setSteps(result.steps);
            setTextFinal(result.text_final);
        } catch {
            setError('Jaringan terganggu, coba lagi.');
        } finally {
            setBusy(false);
        }
    }

    return (
        <>
            <Head title="Pra-Pemrosesan Data" />

            <div className="flex flex-col gap-6">
                <div className="flex flex-col gap-4">
                    <p className="ak-hud-label">
                        Masukkan ulasan yang ingin diproses melalui lima tahap
                        pra-pemrosesan: case folding, cleaning, tokenisasi,
                        filtering, dan stemming.
                    </p>

                    <form onSubmit={runPreprocess} className="flex flex-col gap-4">
                        <div className="flex flex-wrap gap-1.5">
                            {EXAMPLES.map((example, index) => (
                                <button
                                    key={index}
                                    type="button"
                                    onClick={() => setInputText(example)}
                                    disabled={busy}
                                    className={cn(
                                        'ak-clip-sm border-ak-line bg-ak-raised/60 text-ak-faint hover:border-ak-gold/40 hover:text-ak-muted border px-2.5 py-1 text-[11px] transition-colors disabled:opacity-60',
                                    )}
                                >
                                    Contoh {index + 1}
                                </button>
                            ))}
                        </div>

                        <textarea
                            value={inputText}
                            onChange={(event) =>
                                setInputText(event.target.value)
                            }
                            placeholder="Tulis ulasan dalam bahasa Indonesia / Inggris"
                            rows={4}
                            maxLength={1000}
                            className="ak-clip-sm border-ak-line text-foreground placeholder:text-ak-faint focus:border-ak-gold/50 w-full border bg-[#0a0e14] px-4 py-3 text-sm outline-none"
                        />

                        <div className="flex items-center justify-between gap-3">
                            <p className="ak-mono text-ak-faint text-[11px]">
                                {inputText.length}/1000 karakter
                            </p>
                            <Button
                                type="submit"
                                disabled={busy || inputText.trim().length === 0}
                                className="ak-clip-sm from-ak-gold-deep to-ak-gold font-display gap-2 bg-gradient-to-br text-sm font-bold tracking-[0.14em] text-[#1b1408] uppercase hover:brightness-110 disabled:opacity-50"
                            >
                                {busy ? (
                                    <RefreshCw className="size-4 animate-pulse" />
                                ) : (
                                    <Play className="size-4" />
                                )}
                                {busy ? 'Memproses' : 'Jalankan Tahapan'}
                            </Button>
                        </div>
                    </form>

                    {error && (
                        <p className="ak-mono border-ak-negative/40 bg-ak-negative/10 text-ak-negative mt-4 border px-3 py-2 text-[12px]">
                            �s� {error}
                        </p>
                    )}
                </div>

                {steps.length > 0 && (
                    <div className="flex flex-col gap-4">
                        <div className="flex items-center justify-between gap-2">
                            <span className="ak-hud-label text-ak-muted">
                                Hasil Pra-Pemrosesan
                            </span>
                            <span className="ak-mono text-ak-faint text-[11px]">
                                {steps.length} tahap
                            </span>
                        </div>

                        <div className="flex flex-col gap-3">
                            {steps.map((step, index) => (
                                <div
                                    key={step.key}
                                    className="ak-clip-sm border-ak-line bg-ak-raised/50 border p-5"
                                >
                                    <div className="flex items-baseline justify-between gap-2 mb-1">
                                        <span
                                            className="font-display text-ak-muted text-xs font-semibold tracking-[0.2em] uppercase"
                                        >
                                            {String(index + 1).padStart(
                                                2,
                                                '0',
                                            )}{' '}
                                            / {String(steps.length).padStart(
                                                2,
                                                '0',
                                            )}{' '}
                                            {step.label}
                                        </span>
                                        {step.token_count !== null && (
                                            <span className="ak-mono text-ak-faint text-[11px]">
                                                {nf.format(
                                                    step.token_count,
                                                )}{' '}
                                                token
                                            </span>
                                        )}
                                    </div>
                                    <p className="text-ak-faint text-sm mb-3">
                                        {step.deskripsi}
                                    </p>
                                    <div className="bg-[#0a0e14] border border-ak-line rounded p-3 text-sm ak-mono whitespace-pre-line break-words">
                                        {step.output}
                                    </div>
                                </div>
                            ))}
                        </div>

                        <p className="ak-mono text-ak-faint text-[11px] mt-2">
                            Hasil akhir:{' '}
                            <code className="text-ak-gold">{textFinal}</code>
                        </p>
                    </div>
                )}
            </div>
        </>
    );
}

PraPemrosesan.layout = {
    breadcrumbs: [
        {
            title: 'Pra-Pemrosesan',
            href: sentiment.preprocess(),
        },
    ],
};

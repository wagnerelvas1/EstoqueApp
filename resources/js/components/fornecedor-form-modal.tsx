import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import {
    GlassButton,
    GlassField,
    GlassInput,
    GlassModal,
    GlassSwitch,
    GlassTextarea,
} from '@/components/glass-ui';
import {
    store as storeFornecedor,
    update as updateFornecedor,
} from '@/routes/fornecedores';

export type FornecedorRecord = {
    id: number;
    nome: string;
    nome_fantasia: string | null;
    documento: string | null;
    inscricao_estadual: string | null;
    email: string | null;
    telefone: string | null;
    contato_nome: string | null;
    cep: string | null;
    endereco: string | null;
    cidade: string | null;
    estado: string | null;
    observacoes: string | null;
    ativo: boolean;
    arquivado: boolean;
    deleted_at: string | null;
    produtos_count: number;
    movimentacoes_count: number;
    created_at: string | null;
    updated_at: string | null;
};

type FornecedorFormModalProps = {
    open: boolean;
    editing: FornecedorRecord | null;
    onClose: () => void;
};

type FornecedorFormContentProps = {
    editing: FornecedorRecord | null;
    onClose: () => void;
};

function FornecedorFormContent({
    editing,
    onClose,
}: FornecedorFormContentProps) {
    const form = useForm({
        nome: editing?.nome ?? '',
        nome_fantasia: editing?.nome_fantasia ?? '',
        documento: editing?.documento ?? '',
        inscricao_estadual: editing?.inscricao_estadual ?? '',
        email: editing?.email ?? '',
        telefone: editing?.telefone ?? '',
        contato_nome: editing?.contato_nome ?? '',
        cep: editing?.cep ?? '',
        endereco: editing?.endereco ?? '',
        cidade: editing?.cidade ?? '',
        estado: editing?.estado ?? '',
        observacoes: editing?.observacoes ?? '',
        ativo: editing?.ativo ?? true,
    });

    function handleCancel() {
        if (form.processing) {
            return;
        }

        onClose();
    }

    function handleSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (editing) {
            form.patch(updateFornecedor.url(editing.id), {
                preserveScroll: true,
                onSuccess: () => {
                    onClose();
                },
            });
            return;
        }

        form.post(storeFornecedor.url(), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onClose();
            },
        });
    }

    return (
        <form onSubmit={handleSubmit} className="space-y-4">
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <GlassField
                    id="fornecedor-nome"
                    label="Razão social / Nome completo"
                    error={form.errors.nome}
                    required
                >
                    <GlassInput
                        id="fornecedor-nome"
                        type="text"
                        required
                        maxLength={160}
                        placeholder="Ex.: Distribuidora Global Componentes Ltda"
                        value={form.data.nome}
                        hasError={Boolean(form.errors.nome)}
                        onChange={(event) =>
                            form.setData('nome', event.target.value)
                        }
                    />
                </GlassField>

                <GlassField
                    id="fornecedor-fantasia"
                    label="Nome fantasia / Marca comercial"
                    error={form.errors.nome_fantasia}
                >
                    <GlassInput
                        id="fornecedor-fantasia"
                        type="text"
                        maxLength={160}
                        placeholder="Ex.: Global Parts"
                        value={form.data.nome_fantasia}
                        hasError={Boolean(form.errors.nome_fantasia)}
                        onChange={(event) =>
                            form.setData('nome_fantasia', event.target.value)
                        }
                    />
                </GlassField>
            </div>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <GlassField
                    id="fornecedor-documento"
                    label="CNPJ / CPF / Tax ID (opcional)"
                    hint="Pontuação removida automaticamente"
                    error={form.errors.documento}
                    className="sm:col-span-2"
                >
                    <GlassInput
                        id="fornecedor-documento"
                        type="text"
                        maxLength={40}
                        placeholder="Ex.: 12.345.678/0001-99 ou EU123456789"
                        value={form.data.documento}
                        hasError={Boolean(form.errors.documento)}
                        className="font-mono tabular-nums"
                        onChange={(event) =>
                            form.setData('documento', event.target.value)
                        }
                    />
                </GlassField>

                <GlassField
                    id="fornecedor-ie"
                    label="Inscrição Estadual"
                    error={form.errors.inscricao_estadual}
                >
                    <GlassInput
                        id="fornecedor-ie"
                        type="text"
                        maxLength={40}
                        placeholder="Ex.: ISENTO ou nº IE"
                        value={form.data.inscricao_estadual}
                        hasError={Boolean(form.errors.inscricao_estadual)}
                        onChange={(event) =>
                            form.setData(
                                'inscricao_estadual',
                                event.target.value,
                            )
                        }
                    />
                </GlassField>
            </div>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <GlassField
                    id="fornecedor-contato"
                    label="Pessoa de contato"
                    error={form.errors.contato_nome}
                >
                    <GlassInput
                        id="fornecedor-contato"
                        type="text"
                        maxLength={120}
                        placeholder="Ex.: Mariana Alves"
                        value={form.data.contato_nome}
                        hasError={Boolean(form.errors.contato_nome)}
                        onChange={(event) =>
                            form.setData('contato_nome', event.target.value)
                        }
                    />
                </GlassField>

                <GlassField
                    id="fornecedor-email"
                    label="E-mail comercial"
                    error={form.errors.email}
                >
                    <GlassInput
                        id="fornecedor-email"
                        type="email"
                        maxLength={160}
                        placeholder="comercial@fornecedor.com.br"
                        value={form.data.email}
                        hasError={Boolean(form.errors.email)}
                        onChange={(event) =>
                            form.setData('email', event.target.value)
                        }
                    />
                </GlassField>

                <GlassField
                    id="fornecedor-telefone"
                    label="Telefone / WhatsApp"
                    error={form.errors.telefone}
                >
                    <GlassInput
                        id="fornecedor-telefone"
                        type="text"
                        maxLength={30}
                        placeholder="(11) 99876-5432"
                        value={form.data.telefone}
                        hasError={Boolean(form.errors.telefone)}
                        className="tabular-nums"
                        onChange={(event) =>
                            form.setData('telefone', event.target.value)
                        }
                    />
                </GlassField>
            </div>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-12">
                <GlassField
                    id="fornecedor-cep"
                    label="CEP / Postal"
                    error={form.errors.cep}
                    className="sm:col-span-3"
                >
                    <GlassInput
                        id="fornecedor-cep"
                        type="text"
                        maxLength={20}
                        placeholder="01310-100"
                        value={form.data.cep}
                        hasError={Boolean(form.errors.cep)}
                        className="tabular-nums"
                        onChange={(event) =>
                            form.setData('cep', event.target.value)
                        }
                    />
                </GlassField>

                <GlassField
                    id="fornecedor-endereco"
                    label="Logradouro, número e complemento"
                    error={form.errors.endereco}
                    className="sm:col-span-9"
                >
                    <GlassInput
                        id="fornecedor-endereco"
                        type="text"
                        maxLength={255}
                        placeholder="Av. Paulista, 1000 — Sala 42"
                        value={form.data.endereco}
                        hasError={Boolean(form.errors.endereco)}
                        onChange={(event) =>
                            form.setData('endereco', event.target.value)
                        }
                    />
                </GlassField>
            </div>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-12">
                <GlassField
                    id="fornecedor-cidade"
                    label="Cidade"
                    error={form.errors.cidade}
                    className="sm:col-span-8"
                >
                    <GlassInput
                        id="fornecedor-cidade"
                        type="text"
                        maxLength={100}
                        placeholder="São Paulo"
                        value={form.data.cidade}
                        hasError={Boolean(form.errors.cidade)}
                        onChange={(event) =>
                            form.setData('cidade', event.target.value)
                        }
                    />
                </GlassField>

                <GlassField
                    id="fornecedor-estado"
                    label="Estado / UF"
                    error={form.errors.estado}
                    className="sm:col-span-4"
                >
                    <GlassInput
                        id="fornecedor-estado"
                        type="text"
                        maxLength={50}
                        placeholder="SP"
                        value={form.data.estado}
                        hasError={Boolean(form.errors.estado)}
                        onChange={(event) =>
                            form.setData('estado', event.target.value)
                        }
                    />
                </GlassField>
            </div>

            <GlassField
                id="fornecedor-observacoes"
                label="Observações comerciais e condições de compra"
                error={form.errors.observacoes}
            >
                <GlassTextarea
                    id="fornecedor-observacoes"
                    maxLength={2000}
                    placeholder="Prazos médios de entrega, pedido mínimo, política de RMA ou dados bancários de referência..."
                    value={form.data.observacoes}
                    hasError={Boolean(form.errors.observacoes)}
                    onChange={(event) =>
                        form.setData('observacoes', event.target.value)
                    }
                />
            </GlassField>

            <GlassSwitch
                checked={form.data.ativo}
                onChange={(checked) => form.setData('ativo', checked)}
                label="Fornecedor ativo para novas cotações e entradas"
                description="Fornecedores inativos permanecem visíveis no histórico, mas deixam de ser sugeridos como ativos."
            />

            <div className="flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-900/6 pt-4 dark:border-white/8">
                <GlassButton
                    type="button"
                    variant="secondary"
                    disabled={form.processing}
                    onClick={handleCancel}
                >
                    Cancelar
                </GlassButton>
                <GlassButton
                    type="submit"
                    variant="primary"
                    disabled={form.processing}
                >
                    <span>
                        {form.processing
                            ? 'Salvando...'
                            : editing
                              ? 'Salvar Alterações'
                              : 'Cadastrar Fornecedor'}
                    </span>
                </GlassButton>
            </div>
        </form>
    );
}

export function FornecedorFormModal({
    open,
    editing,
    onClose,
}: FornecedorFormModalProps) {
    return (
        <GlassModal
            open={open}
            onClose={onClose}
            size="lg"
            title={
                editing
                    ? `Editar Fornecedor — ${editing.nome_fantasia ?? editing.nome}`
                    : 'Novo Fornecedor'
            }
            description="Suporte flexível a pessoa jurídica, pessoa física ou fornecedor internacional com higienização automática de documento."
        >
            <FornecedorFormContent
                key={
                    editing
                        ? `edit-${editing.id}-${editing.updated_at ?? ''}`
                        : 'create'
                }
                editing={editing}
                onClose={onClose}
            />
        </GlassModal>
    );
}

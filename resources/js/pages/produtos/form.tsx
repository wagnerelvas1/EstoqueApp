import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import type { BadgeTone } from '@/components/glass-ui';
import {
    GlassBadge,
    GlassButton,
    GlassField,
    GlassInput,
    GlassPanel,
    GlassSelect,
    GlassSwitch,
    GlassTextarea,
} from '@/components/glass-ui';
import {
    AlertTriangleIcon,
    ArrowLeftIcon,
    BarcodeIcon,
    PlusIcon,
    SparklesIcon,
    TrashIcon,
} from '@/components/icons';
import { AppLayout } from '@/layouts/app-layout';
import { formatCurrencyBRL, formatPercentage } from '@/lib/formatters';
import {
    index as produtosIndex,
    show as showProduto,
    store as storeProduto,
    update as updateProduto,
} from '@/routes/produtos';

type AtributoPair = {
    chave: string;
    valor: string;
};

type ProdutoFormRecord = {
    id: number;
    nome: string;
    slug: string;
    sku: string;
    codigo_barras: string | null;
    tipo: string;
    categoria_id: number | null;
    unidade_medida_id: number;
    fornecedor_padrao_id: number | null;
    marca: string | null;
    modelo: string | null;
    descricao: string | null;
    preco_custo: string;
    preco_venda: string | null;
    estoque_minimo: string;
    estoque_maximo: string | null;
    controla_estoque: boolean;
    exige_numero_serie: boolean;
    atributos: AtributoPair[];
    ativo: boolean;
};

type ProdutoFormPageProps = {
    mode: 'create' | 'edit';
    produto: ProdutoFormRecord | null;
    preselectedFornecedorId: number | null;
    tiposDisponiveis: Array<{
        value: string;
        label: string;
        badge_tone: BadgeTone;
    }>;
    unidadesMedida: Array<{
        id: number;
        nome: string;
        sigla: string;
        permite_fracionamento: boolean;
        casas_decimais: number;
        ativo: boolean;
    }>;
    categorias: Array<{
        id: number;
        nome: string;
        caminho_completo: string;
        ativo: boolean;
    }>;
    fornecedores: Array<{
        id: number;
        nome: string;
        nome_fantasia: string | null;
        documento: string | null;
        ativo: boolean;
    }>;
};

const SUGGESTED_ATTRIBUTE_KEYS = [
    'Voltagem',
    'Cor',
    'Tamanho',
    'Compatibilidade',
    'Garantia',
    'Material',
] as const;

function resolveStepForDecimals(casasDecimais: number): string {
    if (casasDecimais <= 0) {
        return '1';
    }
    if (casasDecimais === 1) {
        return '0.1';
    }
    if (casasDecimais === 2) {
        return '0.01';
    }
    if (casasDecimais === 3) {
        return '0.001';
    }

    return '0.0001';
}

function buildSkuSuggestion(tipo: string, nome: string): string {
    const prefixes: Record<string, string> = {
        produto: 'PRD',
        peca: 'PEC',
        insumo: 'INS',
        materia_prima: 'MAT',
        kit: 'KIT',
    };

    const prefix = prefixes[tipo] ?? 'ITM';
    const cleanWords = nome
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toUpperCase()
        .replace(/[^A-Z0-9\s]/g, ' ')
        .trim()
        .split(/\s+/)
        .filter(Boolean);

    const middle =
        cleanWords.length > 0
            ? cleanWords
                  .slice(0, 2)
                  .map((word) => word.slice(0, 4))
                  .join('-')
            : 'CAT';

    const suffix = String(Math.floor(100 + Math.random() * 900));

    return `${prefix}-${middle}-${suffix}`;
}

export default function ProdutoFormPage({
    mode,
    produto,
    preselectedFornecedorId,
    tiposDisponiveis,
    unidadesMedida,
    categorias,
    fornecedores,
}: ProdutoFormPageProps) {
    const isEdit = mode === 'edit' && produto !== null;
    const defaultUnit =
        unidadesMedida.find((u) => !u.permite_fracionamento) ??
        unidadesMedida[0];

    const form = useForm({
        nome: produto?.nome ?? '',
        slug: produto?.slug ?? '',
        sku: produto?.sku ?? '',
        codigo_barras: produto?.codigo_barras ?? '',
        tipo: produto?.tipo ?? 'produto',
        categoria_id:
            produto?.categoria_id !== null &&
            produto?.categoria_id !== undefined
                ? String(produto.categoria_id)
                : '',
        unidade_medida_id:
            produto?.unidade_medida_id !== undefined
                ? String(produto.unidade_medida_id)
                : defaultUnit
                  ? String(defaultUnit.id)
                  : '',
        fornecedor_padrao_id:
            produto?.fornecedor_padrao_id !== null &&
            produto?.fornecedor_padrao_id !== undefined
                ? String(produto.fornecedor_padrao_id)
                : preselectedFornecedorId !== null
                  ? String(preselectedFornecedorId)
                  : '',
        marca: produto?.marca ?? '',
        modelo: produto?.modelo ?? '',
        descricao: produto?.descricao ?? '',
        preco_custo: produto?.preco_custo ?? '0.0000',
        preco_venda: produto?.preco_venda ?? '',
        estoque_minimo: produto?.estoque_minimo ?? '0',
        estoque_maximo: produto?.estoque_maximo ?? '',
        controla_estoque: produto?.controla_estoque ?? true,
        exige_numero_serie: produto?.exige_numero_serie ?? false,
        atributos:
            produto && produto.atributos.length > 0 ? produto.atributos : [],
        ativo: produto?.ativo ?? true,
    });

    const selectedUnit = unidadesMedida.find(
        (u) => String(u.id) === form.data.unidade_medida_id,
    );
    const quantityStep = resolveStepForDecimals(
        selectedUnit?.casas_decimais ?? 0,
    );
    const serialConflictsWithUnit =
        form.data.exige_numero_serie &&
        selectedUnit?.permite_fracionamento === true;

    const parsedCost = Number(String(form.data.preco_custo).replace(',', '.'));
    const hasSalePrice = String(form.data.preco_venda).trim() !== '';
    const parsedSale = hasSalePrice
        ? Number(String(form.data.preco_venda).replace(',', '.'))
        : null;

    const unitProfit =
        parsedSale !== null &&
        Number.isFinite(parsedCost) &&
        Number.isFinite(parsedSale)
            ? parsedSale - parsedCost
            : null;
    const saleMargin =
        unitProfit !== null && parsedSale !== null && parsedSale > 0
            ? (unitProfit / parsedSale) * 100
            : null;
    const costMarkup =
        unitProfit !== null && Number.isFinite(parsedCost) && parsedCost > 0
            ? (unitProfit / parsedCost) * 100
            : null;

    function handleGenerateSku() {
        const suggestion = buildSkuSuggestion(form.data.tipo, form.data.nome);
        form.setData('sku', suggestion);
    }

    function handleToggleControlaEstoque(checked: boolean) {
        form.setData({
            ...form.data,
            controla_estoque: checked,
            exige_numero_serie: checked ? form.data.exige_numero_serie : false,
        });
    }

    function handleToggleNumeroSerie(checked: boolean) {
        form.setData({
            ...form.data,
            exige_numero_serie: checked,
            controla_estoque: checked ? true : form.data.controla_estoque,
        });
    }

    function addAttributeRow(suggestedKey = '') {
        form.setData('atributos', [
            ...form.data.atributos,
            { chave: suggestedKey, valor: '' },
        ]);
    }

    function updateAttributeRow(
        index: number,
        field: 'chave' | 'valor',
        value: string,
    ) {
        const next = form.data.atributos.map((item, idx) =>
            idx === index ? { ...item, [field]: value } : item,
        );
        form.setData('atributos', next);
    }

    function removeAttributeRow(index: number) {
        form.setData(
            'atributos',
            form.data.atributos.filter((_, idx) => idx !== index),
        );
    }

    function handleSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (isEdit && produto) {
            form.patch(updateProduto.url(produto.id), {
                preserveScroll: true,
            });
            return;
        }

        form.post(storeProduto.url(), {
            preserveScroll: true,
        });
    }

    const backHref =
        isEdit && produto ? showProduto.url(produto.id) : produtosIndex.url();

    return (
        <>
            <Head
                title={
                    isEdit
                        ? `Editar Produto · ${produto.nome}`
                        : 'Novo Produto no Catálogo'
                }
            />

            <AppLayout
                activeNav="products"
                title={
                    isEdit
                        ? `Editar Produto — ${produto.sku}`
                        : 'Novo Produto no Catálogo'
                }
                subtitle="Configure identificação, classificação multi-segmento, precificação, limites de estoque e atributos dinâmicos."
                headerAction={
                    <Link href={backHref} prefetch>
                        <GlassButton variant="secondary" size="sm">
                            <ArrowLeftIcon className="h-4 w-4" />
                            <span>Voltar</span>
                        </GlassButton>
                    </Link>
                }
            >
                <form onSubmit={handleSubmit} className="space-y-6">
                    {/* Section 1: Identification */}
                    <GlassPanel padding="lg" className="space-y-5">
                        <div className="border-b border-slate-900/6 pb-3.5 dark:border-white/8">
                            <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                                1. Identificação e Códigos Únicos
                            </h2>
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                Nome comercial/técnico, SKU obrigatório, código
                                de barras opcional e slug amigável.
                            </p>
                        </div>

                        <div className="grid grid-cols-1 gap-4 lg:grid-cols-12">
                            <GlassField
                                id="produto-nome"
                                label="Nome do produto / componente"
                                error={form.errors.nome}
                                required
                                className="lg:col-span-7"
                            >
                                <GlassInput
                                    id="produto-nome"
                                    type="text"
                                    required
                                    maxLength={180}
                                    placeholder="Ex.: Módulo Display OLED 6.1 Original"
                                    value={form.data.nome}
                                    hasError={Boolean(form.errors.nome)}
                                    onChange={(event) =>
                                        form.setData('nome', event.target.value)
                                    }
                                />
                            </GlassField>

                            <GlassField
                                id="produto-sku"
                                label="Código SKU"
                                error={form.errors.sku}
                                required
                                className="lg:col-span-5"
                            >
                                <div className="flex items-center gap-2">
                                    <div className="flex-1">
                                        <GlassInput
                                            id="produto-sku"
                                            type="text"
                                            required
                                            maxLength={80}
                                            placeholder="PEC-OLED-610"
                                            value={form.data.sku}
                                            hasError={Boolean(form.errors.sku)}
                                            className="font-mono uppercase tabular-nums"
                                            onChange={(event) =>
                                                form.setData(
                                                    'sku',
                                                    event.target.value.toUpperCase(),
                                                )
                                            }
                                        />
                                    </div>
                                    <GlassButton
                                        type="button"
                                        variant="secondary"
                                        size="md"
                                        title="Gerar sugestão automática de SKU"
                                        onClick={handleGenerateSku}
                                    >
                                        <SparklesIcon className="h-4 w-4 text-sky-600 dark:text-sky-400" />
                                        <span>Gerar SKU</span>
                                    </GlassButton>
                                </div>
                            </GlassField>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <GlassField
                                id="produto-barcode"
                                label="Código de barras (EAN-13, Code-128 ou interno)"
                                hint="Opcional e único quando informado"
                                error={form.errors.codigo_barras}
                            >
                                <GlassInput
                                    id="produto-barcode"
                                    type="text"
                                    maxLength={80}
                                    placeholder="7891234567890"
                                    icon={<BarcodeIcon className="h-4 w-4" />}
                                    value={form.data.codigo_barras}
                                    hasError={Boolean(
                                        form.errors.codigo_barras,
                                    )}
                                    className="font-mono tabular-nums"
                                    onChange={(event) =>
                                        form.setData(
                                            'codigo_barras',
                                            event.target.value,
                                        )
                                    }
                                />
                            </GlassField>

                            <GlassField
                                id="produto-slug"
                                label="Slug identificador (opcional)"
                                hint="Deixe em branco para gerar automaticamente pelo nome"
                                error={form.errors.slug}
                            >
                                <GlassInput
                                    id="produto-slug"
                                    type="text"
                                    maxLength={200}
                                    placeholder="modulo-display-oled-6-1"
                                    value={form.data.slug}
                                    hasError={Boolean(form.errors.slug)}
                                    className="font-mono text-xs"
                                    onChange={(event) =>
                                        form.setData('slug', event.target.value)
                                    }
                                />
                            </GlassField>
                        </div>
                    </GlassPanel>

                    {/* Section 2: Multi-Segment Classification */}
                    <GlassPanel padding="lg" className="space-y-5">
                        <div className="border-b border-slate-900/6 pb-3.5 dark:border-white/8">
                            <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                                2. Classificação Multi-Segmento
                            </h2>
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                Natureza do item, unidade de medida física,
                                categoria hierárquica e fabricante/fornecedor.
                            </p>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <GlassField
                                id="produto-tipo"
                                label="Natureza do item"
                                error={form.errors.tipo}
                                required
                            >
                                <GlassSelect
                                    id="produto-tipo"
                                    value={form.data.tipo}
                                    hasError={Boolean(form.errors.tipo)}
                                    onChange={(event) =>
                                        form.setData('tipo', event.target.value)
                                    }
                                >
                                    {tiposDisponiveis.map((option) => (
                                        <option
                                            key={option.value}
                                            value={option.value}
                                        >
                                            {option.label}
                                        </option>
                                    ))}
                                </GlassSelect>
                            </GlassField>

                            <GlassField
                                id="produto-unidade"
                                label="Unidade de medida"
                                error={form.errors.unidade_medida_id}
                                required
                            >
                                <GlassSelect
                                    id="produto-unidade"
                                    value={form.data.unidade_medida_id}
                                    hasError={Boolean(
                                        form.errors.unidade_medida_id,
                                    )}
                                    onChange={(event) =>
                                        form.setData(
                                            'unidade_medida_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">
                                        Selecione uma unidade...
                                    </option>
                                    {unidadesMedida.map((unit) => (
                                        <option
                                            key={unit.id}
                                            value={String(unit.id)}
                                        >
                                            {unit.sigla} — {unit.nome} (
                                            {unit.permite_fracionamento
                                                ? `${unit.casas_decimais} dec.`
                                                : 'Inteira'}
                                            )
                                        </option>
                                    ))}
                                </GlassSelect>
                            </GlassField>

                            <GlassField
                                id="produto-categoria"
                                label="Categoria (opcional)"
                                error={form.errors.categoria_id}
                            >
                                <GlassSelect
                                    id="produto-categoria"
                                    value={form.data.categoria_id}
                                    hasError={Boolean(form.errors.categoria_id)}
                                    onChange={(event) =>
                                        form.setData(
                                            'categoria_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">Sem categoria</option>
                                    {categorias.map((cat) => (
                                        <option
                                            key={cat.id}
                                            value={String(cat.id)}
                                        >
                                            {cat.caminho_completo}
                                        </option>
                                    ))}
                                </GlassSelect>
                            </GlassField>

                            <GlassField
                                id="produto-fornecedor"
                                label="Fornecedor padrão (opcional)"
                                error={form.errors.fornecedor_padrao_id}
                            >
                                <GlassSelect
                                    id="produto-fornecedor"
                                    value={form.data.fornecedor_padrao_id}
                                    hasError={Boolean(
                                        form.errors.fornecedor_padrao_id,
                                    )}
                                    onChange={(event) =>
                                        form.setData(
                                            'fornecedor_padrao_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">
                                        Sem fornecedor padrão
                                    </option>
                                    {fornecedores.map((forn) => (
                                        <option
                                            key={forn.id}
                                            value={String(forn.id)}
                                        >
                                            {forn.nome_fantasia
                                                ? `${forn.nome} (${forn.nome_fantasia})`
                                                : forn.nome}
                                        </option>
                                    ))}
                                </GlassSelect>
                            </GlassField>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <GlassField
                                id="produto-marca"
                                label="Marca / Fabricante"
                                error={form.errors.marca}
                            >
                                <GlassInput
                                    id="produto-marca"
                                    type="text"
                                    maxLength={100}
                                    placeholder="Ex.: Samsung, Furukawa, 3M"
                                    value={form.data.marca}
                                    hasError={Boolean(form.errors.marca)}
                                    onChange={(event) =>
                                        form.setData(
                                            'marca',
                                            event.target.value,
                                        )
                                    }
                                />
                            </GlassField>

                            <GlassField
                                id="produto-modelo"
                                label="Modelo / Referência técnica"
                                error={form.errors.modelo}
                            >
                                <GlassInput
                                    id="produto-modelo"
                                    type="text"
                                    maxLength={100}
                                    placeholder="Ex.: SM-S911B / Cat6 UTP"
                                    value={form.data.modelo}
                                    hasError={Boolean(form.errors.modelo)}
                                    onChange={(event) =>
                                        form.setData(
                                            'modelo',
                                            event.target.value,
                                        )
                                    }
                                />
                            </GlassField>
                        </div>

                        <GlassField
                            id="produto-descricao"
                            label="Descrição técnica e orientações operacionais"
                            error={form.errors.descricao}
                        >
                            <GlassTextarea
                                id="produto-descricao"
                                maxLength={5000}
                                placeholder="Aplicações recomendadas, cuidados de armazenagem ou composição do kit..."
                                value={form.data.descricao}
                                hasError={Boolean(form.errors.descricao)}
                                onChange={(event) =>
                                    form.setData(
                                        'descricao',
                                        event.target.value,
                                    )
                                }
                            />
                        </GlassField>
                    </GlassPanel>

                    {/* Section 3: Pricing & Stock Governance */}
                    <GlassPanel padding="lg" className="space-y-5">
                        <div className="border-b border-slate-900/6 pb-3.5 dark:border-white/8">
                            <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                                3. Precificação e Governança de Estoque
                            </h2>
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                Custo base até 4 casas decimais, preço de venda
                                opcional e limites alinhados à unidade de
                                medida.
                            </p>
                        </div>

                        <div className="grid grid-cols-1 gap-4 lg:grid-cols-12">
                            <GlassField
                                id="produto-custo"
                                label="Preço de custo (R$)"
                                hint="Precisão DECIMAL(15,4)"
                                error={form.errors.preco_custo}
                                required
                                className="lg:col-span-3"
                            >
                                <GlassInput
                                    id="produto-custo"
                                    type="number"
                                    step="0.0001"
                                    min="0"
                                    required
                                    value={form.data.preco_custo}
                                    hasError={Boolean(form.errors.preco_custo)}
                                    className="tabular-nums"
                                    onChange={(event) =>
                                        form.setData(
                                            'preco_custo',
                                            event.target.value,
                                        )
                                    }
                                />
                            </GlassField>

                            <GlassField
                                id="produto-venda"
                                label="Preço de venda (R$ — opcional)"
                                hint="Vazio para insumos internos/garantia"
                                error={form.errors.preco_venda}
                                className="lg:col-span-3"
                            >
                                <GlassInput
                                    id="produto-venda"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    placeholder="Sem venda avulsa"
                                    value={form.data.preco_venda}
                                    hasError={Boolean(form.errors.preco_venda)}
                                    className="tabular-nums"
                                    onChange={(event) =>
                                        form.setData(
                                            'preco_venda',
                                            event.target.value,
                                        )
                                    }
                                />
                            </GlassField>

                            <div className="glass-subtle flex flex-col justify-center rounded-2xl p-4 lg:col-span-6">
                                {unitProfit !== null ? (
                                    <div className="grid grid-cols-3 gap-3 text-center sm:text-left">
                                        <div>
                                            <p className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                                Resultado Unitário
                                            </p>
                                            <p className="mt-0.5 text-sm font-semibold text-slate-900 tabular-nums dark:text-slate-100">
                                                {formatCurrencyBRL(unitProfit)}
                                            </p>
                                        </div>
                                        <div>
                                            <p className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                                Margem s/ Venda
                                            </p>
                                            <p className="mt-0.5 text-sm font-semibold text-slate-900 tabular-nums dark:text-slate-100">
                                                {formatPercentage(saleMargin)}
                                            </p>
                                        </div>
                                        <div>
                                            <p className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                                Markup s/ Custo
                                            </p>
                                            <p className="mt-0.5 text-sm font-semibold text-slate-900 tabular-nums dark:text-slate-100">
                                                {formatPercentage(costMarkup)}
                                            </p>
                                        </div>
                                    </div>
                                ) : (
                                    <div className="flex items-center justify-between gap-3">
                                        <div>
                                            <p className="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                                Item configurado sem preço de
                                                venda comercial
                                            </p>
                                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                                Ideal para insumos internos,
                                                materiais de consumo ou peças
                                                exclusivas de garantia.
                                            </p>
                                        </div>
                                        <GlassBadge tone="neutral">
                                            Uso Interno
                                        </GlassBadge>
                                    </div>
                                )}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <GlassField
                                id="produto-minimo"
                                label={`Estoque mínimo global (${selectedUnit?.sigla ?? 'UN'})`}
                                hint={
                                    selectedUnit
                                        ? selectedUnit.permite_fracionamento
                                            ? `Aceita até ${selectedUnit.casas_decimais} casa(s) decimal(is)`
                                            : 'Unidade inteira (sem casas decimais)'
                                        : undefined
                                }
                                error={form.errors.estoque_minimo}
                                required
                            >
                                <GlassInput
                                    id="produto-minimo"
                                    type="number"
                                    step={quantityStep}
                                    min="0"
                                    required
                                    value={form.data.estoque_minimo}
                                    hasError={Boolean(
                                        form.errors.estoque_minimo,
                                    )}
                                    className="tabular-nums"
                                    onChange={(event) =>
                                        form.setData(
                                            'estoque_minimo',
                                            event.target.value,
                                        )
                                    }
                                />
                            </GlassField>

                            <GlassField
                                id="produto-maximo"
                                label={`Estoque máximo global (${selectedUnit?.sigla ?? 'UN'} — opcional)`}
                                hint="Quando informado, deve ser maior ou igual ao estoque mínimo"
                                error={form.errors.estoque_maximo}
                            >
                                <GlassInput
                                    id="produto-maximo"
                                    type="number"
                                    step={quantityStep}
                                    min="0"
                                    placeholder="Sem teto máximo definido"
                                    value={form.data.estoque_maximo}
                                    hasError={Boolean(
                                        form.errors.estoque_maximo,
                                    )}
                                    className="tabular-nums"
                                    onChange={(event) =>
                                        form.setData(
                                            'estoque_maximo',
                                            event.target.value,
                                        )
                                    }
                                />
                            </GlassField>
                        </div>

                        <div className="space-y-2.5 pt-1">
                            <div className="space-y-1.5">
                                <GlassSwitch
                                    checked={form.data.controla_estoque}
                                    disabled={form.data.exige_numero_serie}
                                    onChange={handleToggleControlaEstoque}
                                    label="Controlar saldo físico e reservas de estoque"
                                    description="Desative apenas para serviços ou itens não estocáveis."
                                />
                                {form.errors.controla_estoque && (
                                    <p
                                        role="alert"
                                        className="text-xs font-medium text-rose-600 dark:text-rose-400"
                                    >
                                        {form.errors.controla_estoque}
                                    </p>
                                )}
                            </div>

                            <div className="space-y-1.5">
                                <GlassSwitch
                                    checked={form.data.exige_numero_serie}
                                    onChange={handleToggleNumeroSerie}
                                    label="Exigir rastreabilidade individual por Número de Série"
                                    description="Obriga controle de estoque ativo e unidade de medida inteira (não fracionável)."
                                />
                                {serialConflictsWithUnit && (
                                    <div className="flex items-center gap-2 rounded-xl bg-amber-500/12 px-3 py-2 text-xs font-medium text-amber-800 dark:bg-amber-400/15 dark:text-amber-200">
                                        <AlertTriangleIcon className="h-4 w-4 shrink-0" />
                                        <span>
                                            A unidade selecionada (
                                            {selectedUnit?.sigla}) é
                                            fracionável. Selecione uma unidade
                                            inteira (ex.: UN) para salvar com
                                            número de série.
                                        </span>
                                    </div>
                                )}
                                {form.errors.exige_numero_serie && (
                                    <p
                                        role="alert"
                                        className="text-xs font-medium text-rose-600 dark:text-rose-400"
                                    >
                                        {form.errors.exige_numero_serie}
                                    </p>
                                )}
                            </div>

                            <GlassSwitch
                                checked={form.data.ativo}
                                onChange={(checked) =>
                                    form.setData('ativo', checked)
                                }
                                label="Produto ativo para operações"
                                description="Produtos inativos permanecem no histórico, mas bloqueiam novas entradas e saídas."
                            />
                        </div>
                    </GlassPanel>

                    {/* Section 4: Dynamic JSON Attributes Builder */}
                    <GlassPanel padding="lg" className="space-y-5">
                        <div className="flex flex-wrap items-start justify-between gap-3 border-b border-slate-900/6 pb-3.5 dark:border-white/8">
                            <div>
                                <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                                    4. Atributos Personalizados (JSON
                                    Multi-Segmento)
                                </h2>
                                <p className="text-xs text-slate-500 dark:text-slate-400">
                                    Adicione especificações livres (ex.:
                                    Voltagem, Cor, Tamanho, Compatibilidade) sem
                                    acoplar colunas fixas.
                                </p>
                            </div>
                            <GlassButton
                                type="button"
                                variant="secondary"
                                size="sm"
                                onClick={() => addAttributeRow()}
                            >
                                <PlusIcon className="h-4 w-4" />
                                <span>Adicionar Atributo</span>
                            </GlassButton>
                        </div>

                        <div className="flex flex-wrap items-center gap-1.5">
                            <span className="text-xs text-slate-500 dark:text-slate-400">
                                Sugestões rápidas:
                            </span>
                            {SUGGESTED_ATTRIBUTE_KEYS.map((keyName) => {
                                const alreadyUsed = form.data.atributos.some(
                                    (a) =>
                                        a.chave.trim().toLowerCase() ===
                                        keyName.toLowerCase(),
                                );

                                return (
                                    <button
                                        key={keyName}
                                        type="button"
                                        disabled={alreadyUsed}
                                        onClick={() => addAttributeRow(keyName)}
                                        className="glass-subtle cursor-pointer rounded-full px-2.5 py-1 text-xs font-medium text-slate-700 transition-colors hover:bg-white/80 disabled:cursor-not-allowed disabled:opacity-40 dark:text-slate-300 dark:hover:bg-white/10"
                                    >
                                        + {keyName}
                                    </button>
                                );
                            })}
                        </div>

                        {form.errors.atributos && (
                            <p
                                role="alert"
                                className="text-xs font-medium text-rose-600 dark:text-rose-400"
                            >
                                {form.errors.atributos}
                            </p>
                        )}

                        {form.data.atributos.length === 0 ? (
                            <div className="glass-subtle rounded-2xl px-4 py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                                Nenhum atributo personalizado adicionado. Use os
                                atalhos acima ou clique em &ldquo;Adicionar
                                Atributo&rdquo; quando desejar detalhar
                                características técnicas.
                            </div>
                        ) : (
                            <div className="space-y-2.5">
                                {form.data.atributos.map((item, index) => (
                                    <div
                                        key={index}
                                        className="grid grid-cols-1 gap-2.5 sm:grid-cols-12 sm:items-center"
                                    >
                                        <div className="sm:col-span-5">
                                            <GlassInput
                                                type="text"
                                                maxLength={80}
                                                placeholder="Nome do atributo (ex.: Voltagem)"
                                                aria-label={`Chave do atributo ${index + 1}`}
                                                value={item.chave}
                                                onChange={(event) =>
                                                    updateAttributeRow(
                                                        index,
                                                        'chave',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div className="sm:col-span-6">
                                            <GlassInput
                                                type="text"
                                                maxLength={255}
                                                placeholder="Valor (ex.: Bivolt 110/220V)"
                                                aria-label={`Valor do atributo ${index + 1}`}
                                                value={item.valor}
                                                onChange={(event) =>
                                                    updateAttributeRow(
                                                        index,
                                                        'valor',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div className="flex justify-end sm:col-span-1">
                                            <GlassButton
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                aria-label={`Remover atributo ${index + 1}`}
                                                onClick={() =>
                                                    removeAttributeRow(index)
                                                }
                                                className="text-rose-600 hover:bg-rose-500/10 dark:text-rose-400 dark:hover:bg-rose-400/15"
                                            >
                                                <TrashIcon className="h-4 w-4" />
                                            </GlassButton>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </GlassPanel>

                    <div className="flex flex-wrap items-center justify-end gap-3">
                        <Link href={backHref} prefetch>
                            <GlassButton
                                type="button"
                                variant="secondary"
                                size="lg"
                                disabled={form.processing}
                            >
                                Cancelar
                            </GlassButton>
                        </Link>
                        <GlassButton
                            type="submit"
                            variant="primary"
                            size="lg"
                            disabled={form.processing}
                        >
                            <span>
                                {form.processing
                                    ? 'Salvando...'
                                    : isEdit
                                      ? 'Salvar Alterações'
                                      : 'Cadastrar Produto'}
                            </span>
                        </GlassButton>
                    </div>
                </form>
            </AppLayout>
        </>
    );
}

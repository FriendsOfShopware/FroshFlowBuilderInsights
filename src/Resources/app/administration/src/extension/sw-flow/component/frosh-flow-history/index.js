import template from './frosh-flow-history.html.twig';

const { Component, Store, Mixin } = Shopware;
const { Criteria } = Shopware.Data;
const { mapState } = Component.getComponentHelper();

const STATE_ERROR = 'error';
const STATE_RESOLVED = 'resolved';
const RESOLVE_BATCH_SIZE = 250;

Component.register('frosh-flow-history', {
    template,
    inject: ['repositoryFactory'],
    mixins: [Mixin.getByName('notification')],
    props: {
        isLoading: {
            type: Boolean,
            required: false,
            default: false,
        },
    },
    data: () => {
        return {
            modalEntry: null,
            openErrorCount: 0,
            isResolving: false,
        };
    },
    computed: {
        columns() {
            return [
                {
                    property: 'createdAt',
                    label: this.$tc(
                        'frosh-flow-builder-insights.history.columns.executedAt'
                    ),
                    primary: true,
                },
                {
                    property: 'state',
                    label: this.$tc(
                        'frosh-flow-builder-insights.history.columns.status'
                    ),
                },
                {
                    property: 'triggeredBy',
                    label: this.$tc(
                        'frosh-flow-builder-insights.history.columns.triggeredBy'
                    ),
                },
            ];
        },
        dateFilter() {
            return Shopware.Filter.getByName('date');
        },
        flowStateRepository() {
            return this.repositoryFactory.create('frosh_flow_state');
        },
        flowId() {
            return this.flow?.id ?? null;
        },
        ...mapState(() => Store.get('swFlow'), ['flow']),
    },
    watch: {
        flowId: {
            immediate: true,
            handler() {
                this.loadOpenErrorCount();
            },
        },
    },
    methods: {
        getStateColor(state) {
            const colorMap = {
                success: '#37d046',
                error: '#de294c',
                resolved: '#8a9bb0',
            };

            return colorMap[state] || '#d1d9e0';
        },

        openDetailsModal(item) {
            this.modalEntry = item;
        },
        onCloseModal() {
            this.modalEntry = null;
        },

        openErrorCriteria(limit) {
            const criteria = new Criteria(1, limit);
            criteria.addFilter(Criteria.equals('flowId', this.flowId));
            criteria.addFilter(Criteria.equals('state', STATE_ERROR));
            criteria.setTotalCountMode(1);

            return criteria;
        },

        async loadOpenErrorCount() {
            if (!this.flowId) {
                this.openErrorCount = 0;

                return;
            }

            const result = await this.flowStateRepository.search(
                this.openErrorCriteria(1),
                Shopware.Context.api
            );
            this.openErrorCount = result.total ?? 0;
        },

        async markResolved(item) {
            await this.resolve(async () => {
                const entity = await this.flowStateRepository.get(
                    item.id,
                    Shopware.Context.api
                );
                if (entity && entity.state === STATE_ERROR) {
                    entity.state = STATE_RESOLVED;
                    await this.flowStateRepository.save(
                        entity,
                        Shopware.Context.api
                    );
                }
            });
        },

        async markAllResolved() {
            await this.resolve(async () => {
                // Covers the errors beyond the entries shown in the grid as well.
                for (;;) {
                    const errors = await this.flowStateRepository.search(
                        this.openErrorCriteria(RESOLVE_BATCH_SIZE),
                        Shopware.Context.api
                    );
                    if (errors.length === 0) {
                        return;
                    }
                    errors.forEach((entity) => {
                        entity.state = STATE_RESOLVED;
                    });
                    await this.flowStateRepository.saveAll(
                        errors,
                        Shopware.Context.api
                    );
                }
            });
        },

        async resolve(action) {
            this.isResolving = true;
            try {
                await action();
                this.createNotificationSuccess({
                    message: this.$tc(
                        'frosh-flow-builder-insights.history.notification.resolved'
                    ),
                });
            } catch {
                this.createNotificationError({
                    message: this.$tc(
                        'frosh-flow-builder-insights.history.notification.resolveFailed'
                    ),
                });
            } finally {
                await this.reloadHistory();
                this.isResolving = false;
            }
        },

        async reloadHistory() {
            if (!this.flowId) {
                return;
            }

            // Fresh entities, so the flow itself gets no unsaved changes.
            const criteria = new Criteria(1, 25);
            criteria.addFilter(Criteria.equals('flowId', this.flowId));
            criteria.addAssociation('user');
            criteria.addAssociation('integration');
            criteria.addAssociation('customer');
            criteria.addSorting(Criteria.sort('createdAt', 'DESC'));

            const [states] = await Promise.all([
                this.flowStateRepository.search(criteria, Shopware.Context.api),
                this.loadOpenErrorCount(),
            ]);
            this.flow.extensions.froshFlowStates = states;
        },
    },
});

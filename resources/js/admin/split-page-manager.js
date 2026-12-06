export function splitPageManager(manager) {
    const data = {};
    const methods = {};
    const computed = {};

    Object.entries(Object.getOwnPropertyDescriptors(manager || {})).forEach(([key, descriptor]) => {
        if (descriptor.get) {
            computed[key] = descriptor.get;
            return;
        }

        const value = descriptor.value;

        if (typeof value === 'function') {
            methods[key] = value;
            return;
        }

        data[key] = value;
    });

    return { data, methods, computed };
}

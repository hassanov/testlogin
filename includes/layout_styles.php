<style>
    body {
        margin: 0;
        padding: 0;
        overflow-x: hidden;
    }
    .layout-container {
        display: flex;
        min-height: 100vh;
    }
    .sidebar-wrapper {
        width: 280px;
        background: #f8f9fa;
        border-right: 1px solid #dee2e6;
        display: flex;
        flex-direction: column;
        position: fixed;
        height: 100vh;
        overflow-y: auto;
    }
    .main-content {
        flex: 1;
        margin-left: 280px;
        padding: 2rem;
        width: calc(100% - 280px);
    }
    @media (max-width: 768px) {
        .sidebar-wrapper {
            display: none;
        }
        .main-content {
            margin-left: 0;
            width: 100%;
        }
    }
</style>

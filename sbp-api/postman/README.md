# Postman Files

Files:

- `SBP-ERP-API.postman_collection.json`
- `SBP-ERP-DailyReport-Test.postman_collection.json`
- `SBP-ERP-Complete-With-Project.postman_collection.json`
- `SBP-ERP-Local.postman_environment.json`

Bruno companion:

- `../bruno/`

Suggested usage:

1. Import both files into Postman.
2. Select environment `SBP ERP Local`.
3. Fill these variables:
    - `projectId`
    - `materialId`
    - `equipmentId`
    - `laborTypeId`
4. Run `Auth / Login`
5. Run `RAP / Create RAP Header`
6. Run `RAP / Add Parent RAP Item`
7. Run `RAP / Add Child RAP Item` or one of the RAP item requests with nested costing data
8. Run `RAP / Calculate RAP Header`
9. Run `RAP / Get RAP Header`

Notes:

- `Login` stores `token` and `userId` automatically into **environment variables** if the response is successful.
- `Create RAP Header` stores `rapHeaderId` automatically into **environment variable**.
- `Add Parent RAP Item` stores `parentItemId` automatically into **environment variable**.
- Current RAP routes in the codebase do not require bearer auth yet, so the collection does not enforce `Authorization`.

Complete end-to-end flow with project creation:

1. Import `SBP-ERP-Complete-With-Project.postman_collection.json`.
2. Fill only base auth variables in environment:
    - `baseUrl`
    - `email`
    - `password`
3. Run the folders in order from top to bottom.
4. The collection auto-generates project/master-data variables and stores created IDs automatically.
5. Approval requests use `Bearer {{token}}` and dashboard/journal checks are included in the same flow.

Daily Report test flow:

1. Import `SBP-ERP-DailyReport-Test.postman_collection.json`.
2. Ensure environment variables are filled:
    - `baseUrl`
    - `projectId`
    - `userId`
    - `equipmentId`
    - `rapItemId` (for work item request)
3. Run requests in sequence from top to bottom inside folder `Daily Report`.
4. `Create Daily Report` stores `dailyReportId` automatically.
5. The collection includes both valid and invalid HM equipment tests.

Bruno flow:

1. Open folder `sbp-api/bruno` in Bruno.
2. Choose environment `local`.
3. Run requests in sequence.
4. Bruno variables mirror the Postman complete-flow collection and are persisted during the run.

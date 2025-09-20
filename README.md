# **Task Management API Backend**

This project serves as the backend API for a task management application. It is built with a focus on clean architecture, security, and real-time communication, providing a robust set of endpoints for user and task management.

## **🚀 Technologies**

* **Framework**: Laravel 12  
* **Backend Language**: PHP 8.2  
* **Database**: MySQL  
* **Real-time Communication**: Laravel Reverb (WebSockets)  
* **Authentication**: Laravel Sanctum (for API token authentication)

## **✨ Features**

The application provides the following core functionalities:

### **1\. Login Mechanism**

A secure login mechanism is implemented using Laravel Sanctum, allowing the frontend application to authenticate and receive API tokens for subsequent requests.

### **2\. User Management**

The API distinguishes between two types of users:

#### **a) Admin Users (Superadmin)**

Admin users have elevated permissions and are able to manage other users and tasks.

#### **b) Ordinary Users (Employees)**

These users are the ones tasks are assigned to. The application provides several features for managing them:

* **User Listing**: Display all users with the ability to filter by status and search by email and name.  
* **Status Toggling**: Admins can activate or deactivate users. An activated user can be assigned tasks, while a deactivated user cannot.

### **3\. Task Management**

Tasks are a central part of the application and have the following properties and behaviors:

* **Assignment**: Tasks must be assigned to an **active** user.  
* **Uniqueness**: A task title must be unique per user. For example, "Go to the grocery store" cannot be assigned twice to the same user, but it can be assigned to two different users.  
* **Status**: Each task has a status (e.g., "pending," "in progress," "completed").  
* **Real-time Notifications**: When a task is assigned or updated, the assigned user receives a real-time notification via Laravel Reverb. This live notification feature is implemented by checking if the assigned user has changed during a task update.

**Special Logic for Task Editing:**

* **Adding a Task**: When adding a new task, the list of assignable users is filtered to only show active users.  
* **Updating a Task**: When updating an existing task, the list of assignable users includes all active users **and** the current user to whom the task is assigned (in case they were deactivated after the task was created).  
* **Task View**: In the task view, tasks assigned to an inactive user are clearly marked in red with a strikethrough.

## **📌 API Endpoints**

| HTTP Method | Endpoint | Description |
| :---- | :---- | :---- |
| POST | /api/login | Authenticates a user and returns a Sanctum token. |
| POST | /api/logout | Logs out the authenticated user. |
| GET | /api/superadmin/viewusers | Gets a list of all users, with options for filtering and searching. |
| PUT | /api/superadmin/user/toggle-status/{id} | Toggles the active status of a specific user. (Admin only) |
| GET | /api/superadmin/tasks/view/{userid?} | Gets a list of tasks. Supports filtering by user, status, due date, and a text search. (Admin only) |
| POST | /api/superadmin/task/add | Creates a new task. |
| POST | /api/superadmin/tasks/check | Checks if a task title already exists for a specific user. |
| PUT | /api/superadmin/task/update/{id} | Updates an existing task. |
| POST | /api/superadmin/tasks/checkedit | Checks for task title uniqueness during an update. |
| DELETE | /api/superadmin/task/delete/{id} | Deletes a single task. |
| POST | /api/superadmin/tasks/deletemany | Deletes multiple tasks by their IDs. |
| GET/POST | /api/superadmin/task/create/{userid?} | Gets data needed to create a new task (users and statuses). |
| GET | /api/superadmin/task/edit/{id} | Gets data for a specific task to populate an edit form. |
| POST | /broadcasting/auth | Authenticates a user for real-time WebSocket events. |


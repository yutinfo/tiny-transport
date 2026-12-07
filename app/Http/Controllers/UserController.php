<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use App\Http\Requests\UserCreateRequest;
use App\Http\Requests\UserUpdateRequest;

class UserController extends Controller
{
    private function activityLogger(): ActivityLogger
    {
        return app(ActivityLogger::class);
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {

        return view('admin.user.list',[
            'data'=> User::all()->toArray()
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.user.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(UserCreateRequest $request)
    {
        $user = User::create($request->validated());

        $this->activityLogger()->log(
            'user.created',
            $user,
            [],
            $user->only(['username', 'name', 'last_name', 'email', 'role_name', 'status']),
            'สร้างผู้ใช้ ' . $user->username
        );

        return redirect()->route('admin.users.create')->with('success', "Account successfully registered.");
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {

    }
    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        return view('admin.user.edit',[
            'data'=> User::find($id)
        ]);

    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(UserUpdateRequest $request, $id)
    {
        $user = User::find($id);
        $user->update($request->validated());

        $logger = $this->activityLogger();
        [$old, $new] = $logger->fromModelChanges($user);
        if ($user->wasChanged('password')) {
            $new['password_changed'] = true;
        }
        if ($old !== [] || $new !== []) {
            $logger->log(
                'user.updated',
                $user,
                $old,
                $new,
                'แก้ไขข้อมูลผู้ใช้ ' . $user->username
            );
        }

        return redirect()->route('admin.users.edit',$id)->with('success', "Account successfully registered.");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
